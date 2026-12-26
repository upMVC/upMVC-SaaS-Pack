<?php

declare(strict_types=1);

namespace BitsHost\UpmvcSaas\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Behind a reverse proxy REMOTE_ADDR is the proxy, so keying a limiter on it
 * turns a per-client limit into one bucket for the whole platform.
 */
final class ClientIpUsageTest extends TestCase
{
    public function testPackSourceNeverReadsRawRemoteAddr(): void
    {
        $root = dirname(__DIR__, 2) . '/src';
        $offenders = [];

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            if (preg_match('/\$_SERVER\s*\[\s*[\'"]REMOTE_ADDR[\'"]\s*\]/', $source) === 1) {
                $offenders[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }

        $this->assertSame([], $offenders, 'Use RateLimiter::getClientIp() instead of raw REMOTE_ADDR');
    }
}
