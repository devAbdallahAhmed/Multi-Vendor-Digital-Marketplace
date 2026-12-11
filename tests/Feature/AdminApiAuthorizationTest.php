<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Regression tests for the Admin API authorization hole: the v1/admin group
 * used to sit behind the general auth:sanctum guard, so any registered
 * user's token could approve KYC, download KYC documents, create admins and
 * change payment gateway keys. It now requires the admin-api guard (tokens
 * issued to the Admin model) plus the same Spatie permissions as the web
 * admin. A regular user token is therefore rejected by the guard with 401,
 * and an admin without the section permission gets 403.
 */
class AdminApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private KycVerification $kyc;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['access management', 'manage KYC', 'manage categories', 'review products', 'payment setting'] as $name) {
            Permission::create(['name' => $name, 'guard_name' => 'admin']);
        }
        Role::create(['name' => 'super admin', 'guard_name' => 'admin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = User::factory()->create();
        $this->kyc = KycVerification::create([
            'user_id' => $this->user->id,
            'document_type' => 'nid',
            'document_number' => 'TEST-123456',
            'documents' => ['kyc/test-document.pdf'],
            'status' => 'pending',
        ]);
    }

    private function userToken(): string
    {
        return $this->user->createToken('user_token')->plainTextToken;
    }

    private function adminToken(bool $superAdmin = true): string
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin'.uniqid().'@example.com',
            'password' => 'password',
        ]);

        if ($superAdmin) {
            $admin->assignRole('super admin');
        }

        return $admin->createToken('admin_token')->plainTextToken;
    }

    /** Sensitive admin endpoints: [method, uri, payload] */
    private function sensitiveEndpoints(): array
    {
        return [
            'approve own KYC' => ['PUT', "/api/v1/admin/kyc-requests/{$this->kyc->id}/update-status", ['status' => 'approved']],
            'download KYC document' => ['GET', "/api/v1/admin/kyc-requests/{$this->kyc->id}/download/0", []],
            'create admin' => ['POST', '/api/v1/admin/role/user/store', []],
            'update stripe keys' => ['PUT', '/api/v1/admin/stripe-setting', []],
            'update paypal keys' => ['PUT', '/api/v1/admin/paypal-setting', []],
        ];
    }

    public function test_regular_user_token_is_rejected_on_admin_endpoints(): void
    {
        foreach ($this->sensitiveEndpoints() as $label => [$method, $uri, $payload]) {
            $this->withToken($this->userToken())
                ->json($method, $uri, $payload)
                ->assertUnauthorized();
        }

        $this->assertSame('pending', $this->kyc->fresh()->status);
    }

    public function test_guest_is_rejected_on_admin_endpoints(): void
    {
        foreach ($this->sensitiveEndpoints() as $label => [$method, $uri, $payload]) {
            $this->json($method, $uri, $payload)->assertUnauthorized();
        }
    }

    public function test_admin_without_permission_gets_forbidden(): void
    {
        $this->withToken($this->adminToken(superAdmin: false))
            ->getJson('/api/v1/admin/kyc-requests')
            ->assertForbidden();
    }

    public function test_super_admin_can_still_use_admin_endpoints(): void
    {
        $this->withToken($this->adminToken())
            ->getJson('/api/v1/admin/kyc-requests')
            ->assertOk();
    }
}
