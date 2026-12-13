<?php

declare(strict_types=1);

namespace BitsHost\UpmvcSaas\Ops;

/**
 * Strict Google Tag Manager (GTM) Container ID validator & safe snippet renderer.
 *
 * Accepts only official GTM IDs (/^GTM-[A-Z0-9]{4,12}$/) — never arbitrary JS.
 */
class GtmHelper
{
    public const PATTERN = '/^GTM-[A-Z0-9]{4,12}$/';

    public static function normalize(?string $raw): ?string
    {
        $val = strtoupper(trim((string) $raw));
        if ($val === '') {
            return null;
        }
        if (preg_match(self::PATTERN, $val) !== 1) {
            throw new \InvalidArgumentException('Invalid GTM Container ID. Expected format: GTM-XXXXXXX');
        }

        return $val;
    }

    public static function headSnippet(?string $gtmId): string
    {
        $safe = self::safeId($gtmId);
        if ($safe === null) {
            return "<script>window.dataLayer = window.dataLayer || [];</script>\n";
        }

        return "<script>window.dataLayer = window.dataLayer || [];</script>\n"
            . "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':"
            . "new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],"
            . "j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src="
            . "'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);"
            . "})(window,document,'script','dataLayer','{$safe}');</script>\n";
    }

    public static function bodyNoscript(?string $gtmId): string
    {
        $safe = self::safeId($gtmId);
        if ($safe === null) {
            return '';
        }

        return "<noscript><iframe src=\"https://www.googletagmanager.com/ns.html?id={$safe}\" "
            . "height=\"0\" width=\"0\" style=\"display:none;visibility:hidden\"></iframe></noscript>\n";
    }

    protected static function safeId(?string $raw): ?string
    {
        $val = strtoupper(trim((string) $raw));
        return ($val !== '' && preg_match(self::PATTERN, $val) === 1) ? $val : null;
    }
}
