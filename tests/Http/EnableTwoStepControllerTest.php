<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Http\Controllers\Setup\EnableTwoStepController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EnableTwoStepController::class)]
final class EnableTwoStepControllerTest extends EngineTestCase
{
    public function test_turning_two_step_on_makes_a_secret_and_shows_the_code_to_scan(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->post('/setup/security')->assertRedirect('/setup/scan');

        $user->refresh();

        $this->assertNotNull($user->two_factor_secret);
        $this->assertCount(8, $user->recoveryCodes());
        $this->assertNull($user->two_factor_confirmed_at);
    }

    public function test_once_two_step_is_on_no_open_browser_shows_its_secret_or_codes_or_changes_them(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user)->post('/setup/security');

        $this->asActor($user, fn () => $this->dispatch(new ConfirmTwoStepCommand()));

        $secret = $user->refresh()->two_factor_secret;

        $this->actingAs($user)->get('/setup/codes')->assertOk();
        $this->actingAs($user)->get('/setup/scan')->assertRedirect('/setup/codes');

        $this->travel(11)->minutes();

        $this->actingAs($user)->get('/setup/codes')->assertRedirect('/setup/done');
        $this->actingAs($user)->post('/setup/security')->assertRedirect('/setup/codes');
        $this->actingAs($user)->post('/setup/scan', ['code' => '000000'])->assertRedirect('/setup/codes');

        $this->assertSame($secret, $user->refresh()->two_factor_secret);
    }

    public function test_the_package_has_no_address_of_its_own_and_brings_no_passkeys(): void
    {
        $controllers = array_map(
            static fn ($route): string => (string) $route->getControllerClass(),
            Route::getRoutes()->getRoutes(),
        );

        $this->assertSame([], preg_grep('/^Laravel\\\\(Fortify|Passkeys)/', $controllers));
        $this->assertFalse(Schema::hasTable('passkeys'));
    }
}
