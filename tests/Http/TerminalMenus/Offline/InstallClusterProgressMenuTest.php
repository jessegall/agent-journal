<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Offline\InstallClusterProgressMenu;

#[TerminalMenuTest(InstallClusterProgressMenu::class)]
final class InstallClusterProgressMenuTest extends EngineTestCase
{
    public function test_it_shows_the_steps_of_a_cluster_install_in_their_order(): void
    {
        $response = $this->app->make(InstallClusterProgressMenu::class)->toMenuResponse();
        $states = array_column($response->sections[1]->steps, 'state');

        $this->assertSame('install-cluster-progress', $response->key);

        $this->assertSame(
            ['{state.step_images}', '{state.step_data}', '{state.step_schema}', '{state.step_serve}'],
            $states,
        );
    }
}
