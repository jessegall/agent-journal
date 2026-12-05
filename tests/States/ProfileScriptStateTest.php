<?php

declare(strict_types=1);

namespace Tests\States;

use App\Drivers\Hooks\DriverCapabilities;
use App\Drivers\Hooks\Enums\RewriteSupport;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use App\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Dtos\DraftExpectations;
use App\Scripts\Contracts\ScriptChecker;
use App\Scripts\Data\ScriptSource;
use App\Scripts\States\ProfileScriptState;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\SessionHook;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

#[TestsState(ProfileScriptState::class)]
final class ProfileScriptStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'agent_stacks', 'activity_entries', 'messages', 'message_reads', 'message_handlings', 'profile_revisions', 'profile_drafts', 'profile_draft_revisions',
    ];

    public function test_a_hook_and_a_fact_dispatch_commands_as_the_session_agent(): void
    {
        $profile = ProfileKey::fromString('scripted-writer');
        $this->journal->owner()->installProfiles()->idleAgent('Writer', 'scripted-writer')
            ->sharedInbox('Owner', 'Writer');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Writer');
        $source = new ScriptSource(<<<SCRIPT
            ON EVENT Core.Messages.Events.MessageRead
                IF event.reader.type == "agent"
                    DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: event.inboxId, body: "Read")
                END
            END
            ON AgentNarrated
                CHECK hook.text != ""
                DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: "{$inbox->id}", body: hook.text)
            END
            SCRIPT);
        $check = $this->app->make(ScriptChecker::class)->check($source);
        $this->assertSame([], $check->diagnostics);

        $proposal = TestProposals::of(TestProposals::profile('scripted-writer', ProfileBase::agent()));
        $this->journal->actAs('Owner')->savedProfileDraft($profile, $source);
        $this->journal->run(new ActivateProfilesCommand($proposal, DraftExpectations::fromOptions(['scripted-writer=1'])));
        $this->journal->startSession('Writer', 'Writer');
        $start = $this->journal->testStartCalled('Writer');
        $session = $this->journal->sessionCalled('Writer');
        $original = $this->journal->postMessage('Owner', $inbox, 'Review');
        $script = $this->app->make(StateBuilder::class)->makeAs(ProfileScriptState::class, new SessionStart($session->target));

        $this->journal->runAsStart($start, new ReadMessageCommand($original->id));
        $other = $this->journal->postMessage('Writer', $inbox, 'For the owner');
        $this->journal->asOwner(new ReadMessageCommand($other->id));
        $this->assertSame(1, Message::query()->inInbox($inbox->id)->where('body', 'Read')->count());
        $driver = new DriverCapabilities('journal', 'journal/narration-v1', ['onAgentNarrated'], RewriteSupport::NeedsApproval);

        $this->journal->stateOn('Writer', $script, fn (StateHandle $state) => $state
            ->repliedFor($driver)
            ->steps([SessionHook::narrated('Working')], fn (StateAssert $script) => $script->isLive()));

        $this->assertSame(1, Message::query()->inInbox($inbox->id)->where('body', 'Working')->count());
    }
}
