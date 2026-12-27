<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Actors\JournalActor;
use App\Engine\Options\None;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\ReadsAutomationChats;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Support\MessageCreatedSource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Illuminate\Support\Facades\Bus;
use RuntimeException;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(MessageCreatedSource::class)]
final class ScriptAnswersAutomationTest extends EngineTestCase
{
    use AutomatesChats;
    use ReadsAutomationChats;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_what_a_script_answers_to_it_does_not_set_it_off_again(): void
    {
        Bus::fake([ReplyToMessage::class]);

        $chat = $this->inboxWith($this->actor(), $this->agentActor());

        $source = implode("\n", [
            'USE Journal.Inboxes.Events',
            '',
            'GLOBAL SCOPE Journal.Actors.Scope.Agent',
            '',
            'ON MessageCreated AS event',
            '  REQUIRE event.authorId IS "'.JournalActor::ID.'"',
            '  DISPATCH Journal.Inboxes.Commands.CreateMessage(inboxId: event.inboxId, body: "Still blocked")',
            'END',
            '',
        ]);

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Echo', source: $source)));
        $this->sayingOn(SaidTriggerData::word('blocked'), 'What is missing?', $chat->id);
        $this->domain(InboxesApi::class)->send($chat->id, 'Blocked!');

        $this->assertSame(['Blocked!', 'What is missing?', 'Still blocked'], $this->bodiesIn($chat->id));

        $this->assertSame([
            'stopped' => 1,
            'succeeded' => 1,
        ], $this->endings());
    }
}
