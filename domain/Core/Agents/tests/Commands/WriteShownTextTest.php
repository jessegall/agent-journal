<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\GuardsAgentMessages;
use Domain\Core\Inboxes\Tests\Support\RefusingGuard;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteShownTextCommand::class)]
final class WriteShownTextTest extends EngineTestCase
{
    use GuardsAgentMessages;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_text_that_grows_under_its_key_stays_one_message_of_the_agent(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentOn($this->codexAccount('Agents'));
        $inbox = $this->openInbox('Release', [$this->actor(), $agent]);
        $key = new Some('shown-text');

        $runId = (string) Str::ulid();

        foreach (['I read', 'I read the notes.'] as $text) {
            $this->dispatch(new WriteShownTextCommand($agent->actorId, $runId, $inbox->id, $text, key: $key));
        }

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($inbox->id));

        $this->assertCount(1, $messages);
        $this->assertSame([$agent->actorId, 'I read the notes.'], [$messages->first()->actorId, $messages->first()->body]);
    }

    public function test_of_two_tags_the_refused_one_is_held_back_and_the_other_is_written(): void
    {
        $agent = $this->agentOn($this->codexAccount('Agents'));
        $turn = $this->openInbox('Release', [$this->actor(), $agent]);
        $closed = $this->openInbox('Closed', [$this->actor(), $agent]);
        $open = $this->openInbox('Open', [$this->actor(), $agent]);
        $runId = $this->workInRun($agent, $turn->id)->id;
        $this->guardMessagesWith(new RefusingGuard([$closed->id]));

        $this->recordEvents();

        $words = "![reply:inbox={$closed->id}] Not there.\n![reply:inbox={$open->id}] There.";

        $this->dispatch(new WriteShownTextCommand($agent->actorId, $runId, $turn->id, $words, key: new Some('tags')));

        $this->assertDatabaseHas('messages', ['inbox_id' => $open->id, 'body' => 'There.']);
        $this->assertDatabaseMissing('messages', ['inbox_id' => $closed->id]);
        $this->assertDatabaseMissing('messages', ['inbox_id' => $turn->id]);

        $this->assertRaised(
            AgentMessageRefused::class,
            static fn (AgentMessageRefused $refused): bool => $refused->writerId === $agent->actorId
                && $refused->inboxId->getOrElse('') === $closed->id
                && ! $refused->isAnswered,
        );
    }
}
