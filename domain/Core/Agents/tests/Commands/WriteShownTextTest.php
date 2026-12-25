<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(WriteShownTextCommand::class)]
final class WriteShownTextTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_text_that_grows_under_its_key_stays_one_message_of_the_agent(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentOn($this->codexAccount('Agents'));
        $inbox = $this->openInbox('Release', [$this->actor(), $agent]);
        $key = new Some('shown-text');

        $first = $this->dispatch(new WriteShownTextCommand($agent->actorId, $inbox->id, 'I read', key: $key));
        $again = $this->dispatch(new WriteShownTextCommand($agent->actorId, $inbox->id, 'I read the notes.', key: $key));

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($inbox->id));

        $this->assertSame($first->id, $again->id);
        $this->assertCount(1, $messages);
        $this->assertSame([$agent->actorId, 'I read the notes.'], [$messages->first()->actorId, $messages->first()->body]);
    }
}
