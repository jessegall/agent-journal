<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\WriteChatMark\WriteChatMarkCommand;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[CommandTest(WriteChatMarkCommand::class)]
final class WriteChatMarkTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_one_occurrence_is_written_once(): void
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;
        $runId = $this->startChatRun($user, $chatId);
        $origin = new RunOrigin($runId, $user->actorId(), InboxSubject::of($chatId));

        $first = $this->writeStopped($origin);
        $again = $this->writeStopped($origin);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, ChatMark::query()->inInbox($chatId)->count());
    }

    public function test_a_run_of_an_actor_outside_the_chat_writes_its_mark_too(): void
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->newActor()])->id;
        $runId = $this->startChatRun($user, $chatId);
        $origin = new RunOrigin($runId, $user->actorId(), InboxSubject::of($chatId));

        $this->writeStopped($origin);

        $this->assertSame(1, ChatMark::query()->inInbox($chatId)->count());
    }

    /**
     * Writes the stopped line of the run through the registry; gives the mark.
     */
    private function writeStopped(RunOrigin $origin): ChatMarkResource
    {
        $source = new MarkSource(
            $origin,
            MarkStoppedRun::class,
            MarkRegistry::STOPPED,
            MarkStep::Lifecycle,
            $origin->runId,
        );

        $command = $this->app->make(MarkRegistry::class)
            ->commandOf($source, MarkRegistry::STOPPED, new MarkContent())
            ->get();

        return $this->app->make(CommandBus::class)->dispatch($command)->get();
    }
}
