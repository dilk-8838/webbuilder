<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Services\SiteGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_protected_pages_and_blocked_from_apis(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login');
        $this->getJson('/api/sites')->assertUnauthorized();
        $this->postJson('/sites/generate', ['category' => 'saas', 'tone' => 'clear', 'description' => 'test'])->assertUnauthorized();

        // Public pages remain open
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_register_hashes_password_and_logs_in_and_enforces_strong_password(): void
    {
        // Reject weak password
        $this->post('/register', [
            'name' => 'Alex',
            'email' => 'alex@example.com',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');

        // Accept strong password
        $this->post('/register', [
            'name' => 'Alex Rivera',
            'email' => 'alex@example.com',
            'password' => 'StrongPass9',
            'password_confirmation' => 'StrongPass9',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $user = User::where('email', 'alex@example.com')->firstOrFail();
        $this->assertNotSame('StrongPass9', $user->password);
        $this->assertTrue(Hash::check('StrongPass9', $user->password));
    }

    public function test_login_lockout_and_logout(): void
    {
        User::factory()->create([
            'email' => 'sam@example.com',
            'password' => Hash::make('CorrectPass1'),
        ]);

        // 5 failed attempts trigger lockout
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'sam@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $locked = $this->post('/login', ['email' => 'sam@example.com', 'password' => 'CorrectPass1']);
        $locked->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many', session('errors')->first('email'));

        $this->assertGuest();
    }

    public function test_idor_user_cannot_access_or_modify_another_users_site(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $site = Site::create([
            'user_id' => $owner->id,
            'name' => 'Owner Private Site',
            'slug' => 'owner-private-site',
            'category' => 'portfolio',
            'status' => 'draft',
            'draft_document' => (new SiteGenerator)->buildDeterministic([
                'business_name' => 'Owner Private Site',
                'description' => 'Private portfolio draft.',
            ]),
        ]);

        $this->actingAs($attacker);

        $this->get("/editor/{$site->id}")->assertForbidden();
        $this->get("/sites/{$site->id}/export")->assertForbidden();
        $this->getJson("/api/sites/{$site->id}")->assertForbidden();
        $this->getJson("/api/sites/{$site->id}/security")->assertForbidden();
        $this->getJson("/api/sites/{$site->id}/payments")->assertForbidden();
        $this->postJson("/api/sites/{$site->id}/payments", [
            'provider' => 'razorpay',
            'public_key' => 'stolen',
            'secret_key' => 'stolen',
        ])->assertForbidden();
        $this->patchJson("/api/sites/{$site->id}/draft", ['document' => $site->draft_document])->assertForbidden();
        $this->postJson("/api/sites/{$site->id}/publish")->assertForbidden();
        $this->deleteJson("/api/sites/{$site->id}")->assertForbidden();
        $this->getJson('/api/sites')->assertOk()->assertJsonCount(0, 'sites');
    }

    public function test_account_password_change_and_deletion_cascade_sites(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPass123')]);
        Site::create([
            'user_id' => $user->id,
            'name' => 'My Site',
            'slug' => 'my-site',
            'category' => 'saas',
            'status' => 'draft',
            'draft_document' => (new SiteGenerator)->buildDeterministic([
                'business_name' => 'My Site',
                'description' => 'Owned site.',
            ]),
        ]);

        $this->actingAs($user);

        // Wrong current password rejected
        $this->patch('/account/password', [
            'current_password' => 'WrongPass1',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertSessionHasErrors('current_password');

        // Correct password updates
        $this->patch('/account/password', [
            'current_password' => 'OldPass123',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPass1234', $user->fresh()->password));

        // Account delete cascades owned sites
        $this->delete('/account', ['password' => 'NewPass1234'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('sites', 0);
    }
}
