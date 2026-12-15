<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\Setups\LocalProjectSetupPage;
use Inertia\Testing\AssertableInertia;

#[Tests(LocalProjectSetupPage::class)]
final class LocalProjectSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/setup/local']);

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/LocalProject')
            ->where('header.stage', 2)
            ->where('linkCommand.command', fn (string $command): bool => str_contains($command, '/projects/link/'))
            ->where('isLinked', false));
    }
}
