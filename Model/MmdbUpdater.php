<?php
/**
 * SMCstylus_GeoIPRedirect – Independent country redirects and database management.
 *
 * @package   SMCstylus_GeoIPRedirect
 * @version   1.0.0
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-geoip-redirect
 */
declare(strict_types=1);

namespace SMCstylus\GeoIPRedirect\Model;

use GeoIp2\Database\Reader;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\FlagManager;
use Magento\Framework\Lock\LockManagerInterface;

class MmdbUpdater
{
    private const FLAG = 'smc_geoip_mmdb_update';
    private const MAX_BYTES = 67108864;

    public function __construct(
        private readonly Config $config,
        private readonly FlagManager $flags,
        private readonly LockManagerInterface $lock
    ) {}

    public function state(): array
    {
        $data = $this->flags->getFlagData(self::FLAG);
        return is_array($data) ? $data : [];
    }

    public function status(): array
    {
        $path = $this->config->mmdbPath();
        $reader = null;
        try {
            $reader = new Reader($path);
            $metadata = $reader->metadata();
            return ['available' => true, 'size' => filesize($path), 'updated' => gmdate('Y-m-d H:i:s', (int)filemtime($path)),
                'type' => $metadata->databaseType, 'build' => gmdate('Y-m-d H:i:s', $metadata->buildEpoch),
                'stale' => $metadata->buildEpoch < time() - 35 * 86400];
        } catch (\Throwable) {
            return ['available' => false];
        } finally {
            $reader?->close();
        }
    }

    public function enqueue(): void
    {
        if ($this->config->secret('source/maxmind/account') === '' || $this->config->secret('source/maxmind/license') === '') {
            throw new LocalizedException(__('Save your MaxMind account ID and license key first.'));
        }
        if (!$this->lock->lock(self::FLAG, 0)) {
            throw new LocalizedException(__('An MMDB update is already running.'));
        }
        try {
            $state = $this->state();
            if (($state['status'] ?? '') !== 'queued') {
                $this->flags->saveFlag(self::FLAG, ['status' => 'queued', 'requested_at' => gmdate('Y-m-d H:i:s')]);
            }
        } finally {
            $this->lock->unlock(self::FLAG);
        }
    }

    public function execute(): void
    {
        if (!$this->lock->lock(self::FLAG, 0)) {
            return;
        }
        try {
            $state = $this->state();
            $interval = ['daily' => 86400, 'weekly' => 604800, 'monthly' => 2592000][$this->config->get('source/maxmind/frequency')] ?? 0;
            $lastUpdate = (int)@filemtime($this->config->mmdbPath());
            $lastAttempt = strtotime((string)($state['started_at'] ?? '')) ?: 0;
            $queued = ($state['status'] ?? '') === 'queued';
            if (!$queued && ($interval === 0 || $lastUpdate + $interval > time() || $lastAttempt + 3600 > time())) {
                return;
            }
            if ($this->config->secret('source/maxmind/account') === '' || $this->config->secret('source/maxmind/license') === '') {
                return;
            }
            $state = ['status' => 'running', 'requested_at' => $state['requested_at'] ?? gmdate('Y-m-d H:i:s'), 'started_at' => gmdate('Y-m-d H:i:s')];
            $this->flags->saveFlag(self::FLAG, $state);
            try {
                $this->download();
                $state['status'] = 'succeeded';
            } catch (\Throwable) {
                $state['status'] = 'failed';
                $state['error'] = 'Update failed. Check MaxMind credentials, HTTPS connectivity and var directory permissions. The previous database was retained.';
            }
            $state['finished_at'] = gmdate('Y-m-d H:i:s');
            $this->flags->saveFlag(self::FLAG, $state);
        } finally {
            $this->lock->unlock(self::FLAG);
        }
    }

    private function download(): void
    {
        $path = $this->config->mmdbPath();
        $directory = dirname($path);
        $var = realpath(BP . '/var');
        // Keep downloads in Magento var, including when a parent is a symlink.
        $parent = $directory;
        while (!is_dir($parent) && dirname($parent) !== $parent) {
            $parent = dirname($parent);
        }
        $realParent = realpath($parent);
        if (!$var || !$realParent || ($realParent !== $var && !str_starts_with($realParent, $var . '/'))
            || !str_ends_with($path, '.mmdb') || preg_match('~(?:^|/)\.\.(?:/|$)~', $path)) {
            throw new \RuntimeException('Unsafe MMDB destination.');
        }
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create MMDB directory.');
        }
        $archive = $directory . '/.download-' . bin2hex(random_bytes(12)) . '.tar.gz';
        $stream = fopen($archive, 'xb');
        if (!$stream) {
            throw new \RuntimeException('Cannot create archive.');
        }
        chmod($archive, 0600);
        $curl = curl_init('https://download.maxmind.com/geoip/databases/GeoLite2-Country/download?suffix=tar.gz');
        $size = 0;
        try {
            curl_setopt_array($curl, [
                CURLOPT_USERPWD => $this->config->secret('source/maxmind/account') . ':' . $this->config->secret('source/maxmind/license'),
                CURLOPT_HTTPAUTH => CURLAUTH_BASIC, CURLOPT_UNRESTRICTED_AUTH => false,
                CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 120,
                CURLOPT_WRITEFUNCTION => static function ($handle, string $data) use ($stream, &$size): int {
                    $size += strlen($data);
                    return $size > self::MAX_BYTES ? 0 : (int)fwrite($stream, $data);
                },
            ]);
            $success = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            fclose($stream);
            $stream = null;
            if (!$success || $status !== 200) {
                throw new \RuntimeException('Download failed.');
            }
            $this->installArchive($archive, $path);
        } finally {
            curl_close($curl);
            if (is_resource($stream)) {
                fclose($stream);
            }
            @unlink($archive);
        }
    }

    /** Validate one bounded MMDB entry; never extract archive paths to disk. */
    public function installArchive(string $archive, string $destination): void
    {
        $tar = $archive . '.tar';
        $candidate = tempnam(dirname($destination), '.mmdb-');
        if ($candidate === false) {
            throw new \RuntimeException('Cannot create MMDB candidate.');
        }
        $input = $output = null;
        try {
            $input = gzopen($archive, 'rb');
            $output = fopen($tar, 'xb');
            if (!$input || !$output) {
                throw new \RuntimeException('Cannot open archive.');
            }
            $bytes = 0;
            while (!gzeof($input)) {
                $chunk = gzread($input, 65536);
                if ($chunk === false || ($chunk === '' && !gzeof($input)) || ($bytes += strlen($chunk)) > self::MAX_BYTES * 2 || fwrite($output, $chunk) !== strlen($chunk)) {
                    throw new \RuntimeException('Invalid or oversized archive.');
                }
            }
            gzclose($input);
            fclose($output);
            $input = $output = null;
            $input = fopen($tar, 'rb');
            $found = false;
            while (($header = fread($input, 512)) !== '' && $header !== str_repeat("\0", 512)) {
                if (strlen($header) !== 512) {
                    throw new \RuntimeException('Truncated archive header.');
                }
                $sizeText = trim(substr($header, 124, 12), " \0");
                $checksumText = trim(substr($header, 148, 8), " \0");
                $checksum = array_sum(unpack('C*', substr_replace($header, '        ', 148, 8)));
                if (!preg_match('/^[0-7]+$/D', $sizeText) || !preg_match('/^[0-7]+$/D', $checksumText) || octdec($checksumText) !== $checksum) {
                    throw new \RuntimeException('Invalid archive header.');
                }
                $size = (int)octdec($sizeText);
                $paddedSize = (int)(ceil($size / 512) * 512);
                $offset = ftell($input);
                if ($size > self::MAX_BYTES || $offset + $paddedSize > $bytes) {
                    throw new \RuntimeException('Truncated or oversized archive entry.');
                }
                $name = rtrim(substr($header, 0, 100), "\0");
                if (basename($name) === 'GeoLite2-Country.mmdb') {
                    if ($found || !in_array($header[156], ["\0", '0'], true) || $size < 1024) {
                        throw new \RuntimeException('Invalid MMDB entry.');
                    }
                    $output = fopen($candidate, 'wb');
                    if (!$output || stream_copy_to_stream($input, $output, $size) !== $size) {
                        throw new \RuntimeException('Cannot copy MMDB candidate.');
                    }
                    fclose($output);
                    $output = null;
                    $found = true;
                }
                if (fseek($input, $offset + $paddedSize) !== 0) {
                    throw new \RuntimeException('Cannot read archive.');
                }
            }
            fclose($input);
            $input = null;
            if (!$found) {
                throw new \RuntimeException('MMDB entry missing.');
            }
            $reader = new Reader($candidate);
            try {
                if ($reader->metadata()->databaseType !== 'GeoLite2-Country') {
                    throw new \RuntimeException('Wrong database type.');
                }
            } finally {
                $reader->close();
            }
            chmod($candidate, 0640);
            if (!rename($candidate, $destination)) {
                throw new \RuntimeException('Cannot activate MMDB.');
            }
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_resource($output)) {
                fclose($output);
            }
            @unlink($candidate);
            @unlink($tar);
        }
    }
}
