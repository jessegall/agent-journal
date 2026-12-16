<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Offline\DockerAccessMenu;

#[TerminalMenuTest(DockerAccessMenu::class)]
final class DockerAccessMenuTest extends EngineTestCase
{
    public function test_the_refusal_stands_as_a_warning_above_the_command_and_close_is_the_way_on(): void
    {
        $response = app(DockerAccessMenu::class)->toMenuResponse();
        $sections = $response->sections;

        $this->assertSame('docker-access', $response->key);
        $this->assertSame(['header', 'notice', 'text', 'keys'], array_column($sections, 'type'));
        $this->assertSame(MenuRole::Warning, $sections[1]->role);
        $this->assertContains('{state.access_command}', $sections[2]->lines);
        $this->assertEquals([new Close()->hint(), new Quit()->hint()], $sections[3]->keys);
    }
}
