<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Access;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Access\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsMachinery(AccessConfiguration::class)]
final class AccessConfigurationTest extends TestCase
{
    use RefreshHookDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware([
            'web',
            'auth',
            'journal.user',
        ])->get('/login-test/journal', fn () => 'inside');
        $this->owner = User::factory()->create([
            'email' => 'owner@journal.local',
            'password' => 'secret-password',
        ]);
        config(['journal.access.owner_email' => $this->owner->email]);
        $this->app->forgetScopedInstances();
    }

    public function test_the_owner_signs_in_lands_on_the_opening_page_and_signs_out(): void
    {
        $this->post('/login', [
            'email' => 'owner@journal.local',
            'password' => 'secret-password',
        ])->assertRedirect(route('login.opening'));
        $this->assertAuthenticatedAs($this->owner);
        $this->get('/login-test/journal')->assertOk();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_a_wrong_password_shows_the_framework_validation(): void
    {
        $this->from('/login')->post('/login', [
            'email' => 'owner@journal.local',
            'password' => 'wrong',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * A fresh install's .env names the owner email blank, which is the same as naming none.
     */
    #[DataProvider('unnamedOwnerEmails')]
    public function test_a_journal_without_an_owner_email_is_owned_by_the_account_setup_made(string|null $ownerEmail = null): void
    {
        config(['journal.access.owner_email' => $ownerEmail]);
        $setupOwner = User::createForSetup('Ada', 'ada@journal.local', 'Engine-Notes-1843');
        $this->app->forgetInstance(AccessConfiguration::class);
        $this->app->forgetScopedInstances();

        $this->assertSame($setupOwner->id, $this->app->make(AccessConfiguration::class)->ownerId);
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function unnamedOwnerEmails(): array
    {
        return ['none' => [null], 'blank' => ['']];
    }

    public function test_a_journal_without_an_owner_email_or_a_setup_owner_has_no_owner(): void
    {
        config(['journal.access.owner_email' => null]);
        $this->app->forgetInstance(AccessConfiguration::class);
        $this->app->forgetScopedInstances();

        $this->assertNull($this->app->make(AccessConfiguration::class)->ownerId);
    }

    public function test_registration_is_off_and_two_step_sign_in_needs_a_signed_in_account(): void
    {
        $this->post(
            '/register',
            [
                'name' => 'Someone',
                'email' => 'someone@example.com',
                'password' => 'secret-password',
            ],
        )->assertNotFound();

        $this->get('/user/two-factor-qr-code')->assertRedirect(route('login'));
    }
}
