<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role, string $username): User
    {
        return User::factory()->create(['username' => $username, 'email' => $username.'@example.com', 'password' => 'password123', 'account_type' => $role]);
    }

    private function google(string $id, string $email, ?string $name = null): void
    {
        $google = new GoogleUser;
        $google->map(['id' => $id, 'email' => $email, 'name' => $name]);
        $google->setRaw(['email_verified' => true]);
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($google);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);
    }

    public function test_manual_registration_role_dashboard_and_invalid_role(): void
    {
        foreach (['buyer', 'vendor'] as $role) {
            $this->post('/register', ['username' => $role, 'email' => $role.'@example.com', 'password' => 'password123', 'password_confirmation' => 'password123', 'account_type' => $role])->assertRedirect('/'.$role.'/dashboard');
            $this->assertAuthenticated();
            $this->get('/'.$role.'/dashboard')->assertOk()->assertSee(ucfirst($role).' Dashboard');
            $this->get('/')->assertOk()->assertSee('Dashboard')->assertSee('/'.$role.'/dashboard');
            $this->get('/'.($role === 'buyer' ? 'vendor' : 'buyer').'/dashboard')->assertForbidden();
            $this->post('/logout')->assertRedirect('/');
            $this->assertGuest();
        }
        $this->post('/register', ['username' => 'baduser', 'email' => 'bad@example.com', 'password' => 'password123', 'password_confirmation' => 'password123', 'account_type' => 'admin'])->assertSessionHasErrors('account_type');
        $this->assertDatabaseMissing('users', ['email' => 'bad@example.com']);
    }

    public function test_dashboards_display_role_specific_empty_states(): void
    {
        $buyer = $this->person('buyer', 'dashboardbuyer');
        $vendor = $this->person('vendor', 'dashboardvendor');
        $this->actingAs($buyer)->get('/buyer/dashboard')->assertOk()->assertSee('Recent Contributions')->assertSee('Not available yet')->assertSee('My Group Buys')->assertDontSee('Your listings will appear here');
        $this->actingAs($buyer)->get('/vendor/dashboard')->assertForbidden();
        $this->actingAs($vendor)->get('/vendor/dashboard')->assertOk()->assertSee('My Listings')->assertSee('Clients')->assertSee('Not available yet')->assertDontSee('Recent Contributions');
        $this->actingAs($vendor)->get('/buyer/dashboard')->assertForbidden();
    }

    public function test_password_sign_in_with_username_or_email_returns_home(): void
    {
        foreach (['buyer', 'vendor'] as $role) {
            $user = $this->person($role, $role);
            foreach ([$user->username, $user->email] as $identifier) {
                $this->post('/login', ['login' => $identifier, 'password' => 'password123'])->assertRedirect('/');
                $this->assertAuthenticatedAs($user);
                $this->get('/'.$role.'/dashboard')->assertOk();
                $this->post('/logout');
            }
        }
        $this->get('/buyer/dashboard')->assertRedirect('/login');
    }

    public function test_invalid_passwords_are_rate_limited(): void
    {
        $this->person('buyer', 'throttled');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'throttled', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }
        $this->post('/login', ['login' => 'throttled', 'password' => 'password123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_google_first_registration_and_returning_sign_in_preserve_role(): void
    {
        foreach (['buyer', 'vendor'] as $role) {
            $this->google('google-'.$role, $role.'@example.com');
            $this->withSession(['google_intent' => ['intent' => 'register', 'account_type' => $role]])->get('/auth/google/callback')->assertRedirect('/'.$role.'/dashboard');
            $user = User::where('email', $role.'@example.com')->firstOrFail();
            $this->assertSame($role, $user->account_type);
            $this->post('/logout');
            $this->google('google-'.$role, $role.'@example.com');
            $this->withSession(['google_intent' => ['intent' => 'login']])->get('/auth/google/callback')->assertRedirect('/');
            $this->assertAuthenticatedAs($user);
            $this->assertSame($role, $user->fresh()->account_type);
            $this->post('/logout');
        }
    }

    public function test_google_name_and_profile_are_preserved_across_returning_sign_in(): void
    {
        $this->google('google-name', 'name@example.com', 'Ada Vendor');
        $this->withSession(['google_intent' => ['intent' => 'register', 'account_type' => 'vendor']])->get('/auth/google/callback')->assertRedirect('/vendor/dashboard');
        $user = User::where('google_id', 'google-name')->firstOrFail();
        $username = $user->username;
        $this->assertSame('Ada Vendor', $user->name);
        $this->get('/vendor/dashboard')->assertOk()->assertSee('Welcome, Ada Vendor');
        $this->put('/profile', ['name' => 'Ada Shop', 'username' => 'hijack', 'google_id' => 'hijack'])->assertRedirect('/profile');
        $this->assertSame('Ada Shop', $user->fresh()->name);
        $this->assertSame($username, $user->fresh()->username);
        $this->assertSame('google-name', $user->fresh()->google_id);
        $this->post('/logout');
        $this->google('google-name', 'name@example.com', 'Changed Google Name');
        $this->withSession(['google_intent' => ['intent' => 'login']])->get('/auth/google/callback')->assertRedirect('/');
        $this->get('/vendor/dashboard')->assertSee('Welcome, Ada Shop');
        $this->assertSame('Ada Shop', $user->fresh()->name);
    }

    public function test_generated_google_name_shows_generic_greeting_and_profile_can_change_it(): void
    {
        $user = $this->person('vendor', 'user_272363g3737');
        $user->name = $user->username;
        $user->google_id = 'existing-google';
        $user->save();
        $this->actingAs($user)->get('/vendor/dashboard')->assertOk()->assertSee('Welcome to BuyAsOne')->assertSee('Edit profile');
        $this->get('/profile')->assertOk()->assertSee('Display name');
        $this->put('/profile', ['name' => ''])->assertSessionHasErrors('name');
        $this->put('/profile', ['name' => 'My Store'])->assertRedirect('/profile');
        $this->get('/vendor/dashboard')->assertSee('Welcome, My Store');
        $this->assertSame('user_272363g3737', $user->fresh()->username);
        $this->assertSame('existing-google', $user->fresh()->google_id);
        $this->post('/logout');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_existing_email_requires_password_authentication_and_explicit_link_confirmation(): void
    {
        $user = $this->person('buyer', 'existing');
        $this->google('google-existing', $user->email);
        $this->withSession(['google_intent' => ['intent' => 'register', 'account_type' => 'vendor']])->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
        $this->post('/login', ['login' => $user->username, 'password' => 'password123'])->assertRedirect('/auth/google/link');
        $this->assertNull($user->fresh()->google_id);
        $this->post('/auth/google/link')->assertRedirect('/');
        $this->assertSame('google-existing', $user->fresh()->google_id);
    }

    public function test_google_callback_rejects_missing_oauth_state(): void
    {
        config(['services.google.client_id' => 'client', 'services.google.client_secret' => 'secret']);
        $this->withSession(['google_intent' => ['intent' => 'register', 'account_type' => 'buyer'], 'state' => 'expected'])->get('/auth/google/callback?state=wrong&code=fake')->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_google_cancellation_invalid_intent_and_state_fail_closed(): void
    {
        $this->withSession(['google_intent' => ['intent' => 'register', 'account_type' => 'buyer']])->get('/auth/google/callback?error=access_denied')->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->post('/auth/google', ['intent' => 'register', 'account_type' => 'admin'])->assertSessionHasErrors('account_type');
        $this->assertDatabaseCount('users', 0);
    }
}
