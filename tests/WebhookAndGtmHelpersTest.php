<?php

declare(strict_types=1);

namespace BitsHost\UpmvcSaas\Tests;

use BitsHost\UpmvcSaas\Ops\GtmHelper;
use BitsHost\UpmvcSaas\Security\WebhookSigner;
use PHPUnit\Framework\TestCase;

final class WebhookAndGtmHelpersTest extends TestCase
{
    public function testWebhookSignVerifyAndSsrf(): void
    {
        $body = '{"event":"order.created"}';
        $sig  = WebhookSigner::sign($body, 'whsec_test');
        self::assertTrue(WebhookSigner::verify($body, 'whsec_test', $sig));
        self::assertFalse(WebhookSigner::verify($body . 'x', 'whsec_test', $sig));

        WebhookSigner::assertSafeUrl('https://1.1.1.1/hook', false);
        $this->expectException(\InvalidArgumentException::class);
        WebhookSigner::assertSafeUrl('http://169.254.169.254/latest/meta-data/', true);
    }

    public function testGtmNormalizeAndRender(): void
    {
        self::assertSame('GTM-ABC1234', GtmHelper::normalize(' gtm-abc1234 '));
        self::assertNull(GtmHelper::normalize(''));
        self::assertStringContainsString('GTM-ABC1234', GtmHelper::headSnippet('GTM-ABC1234'));
        self::assertStringContainsString('ns.html?id=GTM-ABC1234', GtmHelper::bodyNoscript('GTM-ABC1234'));

        $this->expectException(\InvalidArgumentException::class);
        GtmHelper::normalize('GTM-1<script>');
    }
}
