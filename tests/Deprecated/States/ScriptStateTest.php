<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\ScriptState;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

#[TestsState(ScriptState::class)]
final class ScriptStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'agent_stacks', 'activity_entries', 'messages', 'message_reads', 'message_handlings', 'profile_revisions', 'profile_drafts', 'profile_draft_revisions',
    ];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    public function test_a_hook_and_a_fact_dispatch_commands_as_the_session_agent(): void
    {
        $profile = StartProfileKey::fromString('scripted-writer');
        $this->journal->owner()->installProfiles()->idleAgent('Writer', 'scripted-writer')
            ->sharedInbox('Owner', 'Writer');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Writer');
        $source = <<<SCRIPT
            ON EVENT Core.Messages.Events.MessageRead
                IF event.reader.type == "agent"
                    DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: event.inboxId, body: "Read")
                END
            END
            ON AgentNarrated
                REQUIRE hook.text != ""
                DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: "{$inbox->id}", body: hook.text)
            END
            SCRIPT;

        $proposal = TestProposal::of(TestProposal::profile('scripted-writer'));
        $this->journal->actAs('Owner')->savedProfileScript($profile, $source);
        $this->journal->activatedSavedProfile($proposal, 'scripted-writer=1');
        $this->journal->startSession('Writer', 'Writer');
        $start = $this->journal->testStartCalled('Writer');
        $session = $this->journal->sessionCalled('Writer');
        $original = $this->journal->postMessage('Owner', $inbox, 'Review');
        $script = $this->app->make(StateBuilder::class)->makeAs(ScriptState::class, new SessionStart($session->target));

        $this->journal->runAsStart($start, new ReadMessageCommand($original->inbox_id, $original->id));
        $other = $this->journal->postMessage('Writer', $inbox, 'For the owner');
        $this->journal->asOwner(new ReadMessageCommand($other->inbox_id, $other->id));
        $this->assertSame(1, Message::query()->inInbox($inbox->id)->where('body', 'Read')->count());
        $driver = new DriverCapability('journal', 'journal/narration-v1', ['onAgentNarrated'], RewriteSupport::NeedsApproval);

        $this->journal->stateOn('Writer', $script, fn (StateHandle $state) => $state
            ->repliedFor($driver)
            ->steps([SessionHook::narrated('Working')], fn (StateAssert $script) => $script->isLive()));

        $this->assertSame(1, Message::query()->inInbox($inbox->id)->where('body', 'Working')->count());
    }
}
