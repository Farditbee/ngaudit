<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSee('Edit Profil')
            ->assertSee('Nama Lengkap')
            ->assertSee('Cakupan Level', false)
            ->assertSee('userDataTable', false);
    }

    public function test_user_can_update_their_own_account_from_the_profile_form(): void
    {
        $user = User::factory()->create([
            'username' => 'old-profile-user',
            'phone' => '081234567890',
            'role' => 'Auditor',
            'level' => 'Dinas',
        ]);

        $response = $this
            ->actingAs($user)
            ->putJson(route('master.user.update', $user), [
                'name' => 'Updated Profile User',
                'username' => 'updated-profile-user',
                'email' => 'updated-profile@example.com',
                'phone' => '089876543210',
                'role' => 'Auditor',
                'level' => 'Dinas',
                'jabatan' => 'Auditor Utama',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Profile User');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'updated-profile-user',
            'email' => 'updated-profile@example.com',
            'phone' => '089876543210',
            'jabatan' => 'Auditor Utama',
        ]);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
