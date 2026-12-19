<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Offline\InstallClusterMenu;

#[TerminalMenuTest(InstallClusterMenu::class)]
final class InstallClusterMenuTest extends EngineTestCase
{
    public function test_it_names_the_cluster_and_the_namespace_and_goes_on_or_back(): void
    {
        $response = $this->app->make(InstallClusterMenu::class)->toMenuResponse();
        $choices = $response->sections[2]->items;

        $this->assertSame('install-cluster', $response->key);
        $this->assertSame(['{state.cluster_line}', '{state.namespace_line}'], $response->sections[1]->lines);
        $this->assertSame(new GoOn()->selection(), $choices[0]->onSelect);
        $this->assertSame(new GoBack()->selection(), $choices[1]->onSelect);
    }
}
