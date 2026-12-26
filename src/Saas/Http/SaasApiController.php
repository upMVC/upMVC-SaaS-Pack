<?php

namespace BitsHost\UpmvcSaas\Http;

use App\Common\Bmvc\BaseApiController;
use App\Etc\Database;

abstract class SaasApiController extends BaseApiController
{
    protected array $tenant;
    protected array $user;
    protected int $tenantId;
    protected \PDO $db;

    public function __construct()
    {
        $this->tenant = $GLOBALS['current_tenant'] ?? [];
        $this->user = $GLOBALS['current_user'] ?? [];
        $this->tenantId = (int) ($this->tenant['id'] ?? 0);
        $this->db = (new Database())->getConnection();
    }

    /**
     * Verified JWT identity, or 401.
     *
     * Identity comes only from $GLOBALS['current_user'], which the kernel jwt
     * middleware sets after verifying the token. Never fall back to request
     * input ($_REQUEST, $_GET, $_POST, cookies): anything there is attacker-chosen.
     *
     * @return array<string, mixed>
     */
    protected function requireUser(): array
    {
        if ((int) ($this->user['sub'] ?? 0) < 1) {
            $this->error('Unauthorized', 401);
        }

        return $this->user;
    }

    /**
     * Tenant id from the verified JWT, or 401 / 403.
     *
     * Rejects tokens without a tenant (e.g. platform_admin, tenant_id = 0) so a
     * tenant-scoped action never runs unscoped.
     */
    protected function requireUserTenantId(): int
    {
        $tenantId = (int) ($this->requireUser()['tenant_id'] ?? 0);
        if ($tenantId < 1) {
            $this->error('No tenant in token', 403);
        }

        return $tenantId;
    }
}
