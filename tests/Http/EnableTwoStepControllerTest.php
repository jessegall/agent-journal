<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Setup\EnableTwoStepController;
use App\Models\User;

#[Tests(EnableTwoStepController::class)]
final class EnableTwoStepControllerTest extends EngineTestCase
{
    public function test_turning_two_step_on_makes_a_secret_and_shows_the_code_to_scan(): void
    {
        $user = User::createFirst('Ada', 'Lovelace', 'ada@example.com', 'secret-words');

        $this->actingAs($user)->post('/setup/security')->assertRedirect('/setup/scan');

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertCount(8, $user->recoveryCodes());
        $this->assertNull($user->two_factor_confirmed_at);
    }
}
