<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_update_admin_password(): void
    {
        $response = $this->put(route('admin.password.update'), [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_update_password_with_valid_credentials(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPassword123!', $admin->fresh()->password));
    }

    public function test_admin_cannot_update_password_with_wrong_current_password(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'WrongPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('OldPassword123!', $admin->fresh()->password));
    }

    public function test_admin_cannot_reuse_same_password_or_mismatch_confirmation(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $samePasswordResponse = $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'OldPassword123!',
                'password' => 'OldPassword123!',
                'password_confirmation' => 'OldPassword123!',
            ]);

        $samePasswordResponse->assertSessionHasErrors('password');

        $mismatchResponse = $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'Different123!',
            ]);

        $mismatchResponse->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('OldPassword123!', $admin->fresh()->password));
    }
}
