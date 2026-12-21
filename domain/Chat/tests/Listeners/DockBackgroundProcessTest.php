<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Options\None;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use Domain\Chat\Listeners\DockBackgroundProcess;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

/**
 * Tests that a process an agent starts shows as a docked card in the chat it works in.
 */
#[ListenerTest(DockBackgroundProcess::class)]
final class DockBackgroundProcessTest extends EngineTestCase
{
    use SeedsDockItems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
    }

    public function test_a_process_an_agent_starts_docks_its_card_in_the_chat(): void
    {
        $chatId = $this->workingChat();

        $this->startProcess();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_process_started_from_an_older_chat_docks_only_there(): void
    {
        $olderChatId = $this->dockChat();
        $newerChatId = $this->dockChat();
        $actor = $this->current()->actor();
        $olderRun = $this->workInRun($actor, $olderChatId);

        $this->workInRun($actor, $newerChatId);

        $this->app->make(CurrentRun::class)->enter($olderRun->asResource());

        $this->startProcess();

        $this->assertSame(1, DockItem::query()->openIn($olderChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($newerChatId)->count());
    }

    /**
     * Starts a named process as an agent does with processes_start.
     */
    private function startProcess(): void
    {
        $this->dispatch(new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('Count to 30', 'sleep 30')));
    }
}
