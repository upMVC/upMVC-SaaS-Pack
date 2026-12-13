<?php

declare(strict_types=1);

namespace BitsHost\UpmvcSaas\Security;

/**
 * Reusable HMAC-SHA256 webhook signer/verifier and SSRF outbound URL guard
 * for multi-tenant upMVC SaaS applications.
 */
class WebhookSigner
{
    public static function sign(string $rawBody, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
    }

    public static function verify(string $rawBody, string $secret, string $signatureHeader): bool
    {
        if ($secret === '' || $signatureHeader === '') {
            return false;
        }

        return hash_equals(self::sign($rawBody, $secret), trim($signatureHeader));
    }

    /**
     * Validate outbound webhook URL against SSRF.
     * Always blocks non-HTTP(S) schemes and cloud metadata hosts; in non-local environments
     * blocks private, loopback, and reserved IP ranges.
     */
    public static function assertSafeUrl(string $url, ?bool $allowLocal = null): void
    {
        $parts  = parse_url(trim($url));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower((string) ($parts['host'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new \InvalidArgumentException('Webhook URL must use http:// or https:// with a valid host.');
        }

        if ($allowLocal === null) {
            $env        = strtolower((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production'));
            $allowLocal = in_array($env, ['local', 'development', 'testing'], true);
        }

        if ($host === '169.254.169.254' || $host === 'metadata.google.internal') {
            throw new \InvalidArgumentException('Webhook URL host is blocked for security.');
        }

        if (!$allowLocal) {
            if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
                throw new \InvalidArgumentException('Private/local webhook hosts are not allowed in production.');
            }
            $ip = filter_var($host, FILTER_VALIDATE_IP) !== false ? $host : gethostbyname($host);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new \InvalidArgumentException('Webhook URL resolves to a private or reserved IP address.');
            }
        }
    }
}
