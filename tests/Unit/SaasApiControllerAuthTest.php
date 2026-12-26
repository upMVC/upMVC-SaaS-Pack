<?php

declare(strict_types=1);

namespace BitsHost\UpmvcSaas\Tests\Unit;

use BitsHost\UpmvcSaas\Http\SaasApiController;
use PHPUnit\Framework\TestCase;

final class SaasApiControllerAuthTest extends TestCase
{
    /** @var array<mixed> */
    private array $requestBackup = [];

    /** @var array<mixed> */
    private array $getBackup = [];

    /** @var array<mixed> */
    private array $postBackup = [];

    protected function setUp(): void
    {
        $this->requestBackup = $_REQUEST;
        $this->getBackup = $_GET;
        $this->postBackup = $_POST;
    }

    protected function tearDown(): void
    {
        $_REQUEST = $this->requestBackup;
        $_GET = $this->getBackup;
        $_POST = $this->postBackup;
        unset($GLOBALS['current_user']);
    }

    public function testRequireUserReturnsVerifiedIdentity(): void
    {
        $user = ['sub' => 7, 'tenant_id' => 3, 'role' => 'tenant_owner'];

        $this->assertSame($user, $this->controller($user)->user());
    }

    public function testRequireUserRejectsMissingIdentity(): void
    {
        $this->expectExceptionObject(new AuthAbort('Unauthorized', 401));
        $this->controller([])->user();
    }

    public function testRequireUserIgnoresIdentityInRequestInput(): void
    {
        $spoofed = ['sub' => 1, 'tenant_id' => 1, 'role' => 'tenant_owner'];
        $_REQUEST['auth_user'] = $spoofed;
        $_GET['auth_user'] = $spoofed;
        $_POST['auth_user'] = $spoofed;
        $_REQUEST['current_user'] = $spoofed;

        $this->expectExceptionObject(new AuthAbort('Unauthorized', 401));
        $this->controller(null)->user();
    }

    public function testRequireUserTenantIdReturnsTenantFromToken(): void
    {
        $this->assertSame(3, $this->controller(['sub' => 7, 'tenant_id' => 3])->tenantId());
    }

    public function testRequireUserTenantIdRejectsTokenWithoutTenant(): void
    {
        $this->expectExceptionObject(new AuthAbort('No tenant in token', 403));
        $this->controller(['sub' => 1, 'tenant_id' => 0, 'role' => 'platform_admin'])->tenantId();
    }

    public function testRequireUserTenantIdRejectsMissingIdentityBeforeTenant(): void
    {
        $_GET['tenant_id'] = '1';
        $_REQUEST['tenant_id'] = '1';

        $this->expectExceptionObject(new AuthAbort('Unauthorized', 401));
        $this->controller([])->tenantId();
    }

    /**
     * @param array<string, mixed>|null $currentUser null leaves $GLOBALS['current_user'] unset
     */
    private function controller(?array $currentUser): AuthProbeController
    {
        if ($currentUser === null) {
            unset($GLOBALS['current_user']);
        } else {
            $GLOBALS['current_user'] = $currentUser;
        }

        return new AuthProbeController();
    }
}

final class AuthAbort extends \RuntimeException
{
}

/**
 * Reads identity the same way SaasApiController does, without opening a
 * database, and turns the exiting error() into an exception the test can see.
 */
final class AuthProbeController extends SaasApiController
{
    public function __construct()
    {
        $this->user = $GLOBALS['current_user'] ?? [];
    }

    /** @return array<string, mixed> */
    public function user(): array
    {
        return $this->requireUser();
    }

    public function tenantId(): int
    {
        return $this->requireUserTenantId();
    }

    protected function error(string $message, int $code = 400): never
    {
        throw new AuthAbort($message, $code);
    }
}
