<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_endpoint_is_accessible_to_guests(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_admin_can_login_with_valid_credentials_and_logout(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@kuproycut.test',
            'password' => Hash::make('SecretAdmin123!'),
        ]);

        $loginResponse = $this->post(route('login.store'), [
            'email' => 'admin@kuproycut.test',
            'password' => 'SecretAdmin123!',
        ]);

        $this->assertAuthenticatedAs($admin);
        $loginResponse->assertRedirect(route('admin.dashboard'));

        $dashboardResponse = $this->get(route('admin.dashboard'));
        $dashboardResponse->assertOk();

        $logoutResponse = $this->post(route('logout'));
        $this->assertGuest();
        $logoutResponse->assertRedirect(route('login'));
    }

    public function test_admin_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'admin@kuproycut.test',
            'password' => Hash::make('SecretAdmin123!'),
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'admin@kuproycut.test',
            'password' => 'WrongPassword!',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_unauthenticated_users_cannot_access_admin_routes(): void
    {
        $protectedRoutes = [
            route('admin.dashboard'),
            route('admin.queues.index'),
            route('admin.customers.index'),
            route('admin.history.index'),
            route('admin.settings.edit'),
            route('admin.qrcode.show'),
        ];

        foreach ($protectedRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }
}
