<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\TerminalCommandMenu;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(TerminalCommandMenu::class)]
final class TerminalCommandMenuTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_a_command_line_expands_and_copies_its_command_alone(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $command = implode(' ', ['ls', 'src']);
        $lineKey = $this->useTool($runId, 'Bash', ToolType::Shell, $command);

        $groups = $this->open("{$chat->id}:{$lineKey}", $actor)->get()->toArray()['groups'];

        $this->assertSame(['expand', 'collapse'], array_column($groups[0]['items'], 'key'));
        $this->assertSame(['collapsed', 'expanded'], array_column($groups[0]['items'], 'display'));
        $this->assertSame($command, $groups[1]['items'][0]['action']['text']);
    }

    public function test_a_background_process_line_copies_its_command(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);

        $runId = $this->startChatRun($actor, $chat->id);

        $this->enterChatRun($runId);

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();

        $command = implode(' ', ['npm', 'start']);

        $process = $this->dispatch(new CreateBackgroundProcessCommand(CreateBackgroundProcessData::from([
            'name' => 'server',
            'command' => $command,
        ])));

        $groups = $this->open("{$chat->id}:{$process->id}", $actor)->get()->toArray()['groups'];

        $this->assertSame($command, $groups[1]['items'][0]['action']['text']);
    }

    public function test_a_line_in_a_chat_the_viewer_is_not_in_gives_its_menu(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $lineKey = $this->useTool($runId, 'Bash', ToolType::Shell, 'ls src');

        $this->assertTrue($this->open("{$chat->id}:{$lineKey}", $this->newActor())->isDefined());
    }

    /**
     * The menu of the line, as the actor opens it.
     *
     * @param  string  $subject
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $subject, Actor $actor): Option
    {
        $request = MenuRequest::from(['key' => TerminalCommandMenu::KEY, 'subject' => $subject, 'actor' => $actor]);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
