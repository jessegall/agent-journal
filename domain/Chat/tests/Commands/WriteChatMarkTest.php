<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Reflection\Reflector;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Commands\WriteChatMark\WriteChatMarkCommand;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteChatMarkCommand::class)]
final class WriteChatMarkTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_one_occurrence_is_written_once(): void
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;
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
        $chatId = $this->openInbox('Talk', [$this->newActor()])->id;
        $runId = $this->startChatRun($user, $chatId);
        $origin = new RunOrigin($runId, $user->actorId(), InboxSubject::of($chatId));

        $this->writeStopped($origin);

        $this->assertSame(1, ChatMark::query()->inInbox($chatId)->count());
    }

    public function test_the_marks_of_two_agents_that_are_written_at_once_leave_each_other_alone(): void
    {
        $this->assertTrue(Reflector::of(WriteChatMarkCommand::class)->hasAttribute(ChangesOwnRows::class));
    }

    /**
     * Writes the stopped line of the run through the registry; gives the mark.
     */
    private function writeStopped(RunOrigin $origin): ChatMarkResource
    {
        $source = new MarkSource(
            $origin,
            MarkStoppedRun::class,
            ToolMarkReader::STOPPED,
            MarkStep::Lifecycle,
            $origin->runId,
        );

        $command = $this->app->make(ToolMarkReader::class)
            ->commandOf($source, ToolMarkReader::STOPPED, new MarkContent())
            ->get();

        return $this->app->make(CommandBus::class)->dispatch($command)->get();
    }
}
