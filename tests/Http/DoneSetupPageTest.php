<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\FirstAccount\DoneSetupPage;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

#[Tests(DoneSetupPage::class)]
final class DoneSetupPageTest extends EngineTestCase
{
    public function test_the_last_step_greets_the_user_by_first_name(): void
    {
        $user = User::createFirst('Ada', 'Lovelace', 'ada@example.com', 'secret-words');

        $this->actingAs($user)->get('/setup/done')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Done')
            ->where('layout.title', fn (string $title): bool => str_ends_with($title, $user->first_name))
            ->where('nextHref', route('setup.accounts')));
    }
}
