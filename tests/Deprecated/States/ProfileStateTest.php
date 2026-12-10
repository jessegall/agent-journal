<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Sessions\States\ProfileState;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The profile state at the bottom of the stack passes a file change its frozen profile grants, refuses one it does not
 * with the reason, once the session's revision is retired refuses every tool, and prepares a stop by the profile's STOP
 * script inside the hook, replying from the run it left.
 */
#[TestsState(ProfileState::class)]
final class ProfileStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    protected const array TABLES = [
        'agent_stacks', 'shell_receipts', 'profile_revisions', 'profile_drafts', 'profile_draft_revisions', 'script_runs',
    ];

    private const string STOP_SCRIPT = "ON STOP\nYIELD \"Check again.\"\nEND";

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->agent('Writer', 'writer');
    }

    public function test_a_granted_change_passes_and_a_protected_one_is_refused(): void
    {
        $this->journal->stateOn('Writer', $this->profileState(), fn (StateHandle $profile) => $profile
            ->fileEdit('notes.md', fn (StateAssert $state) => $state->replies(ReplyType::Delegate))
            ->fileEdit('.codex/auth.json', fn (StateAssert $state) => $state
                ->replies(ReplyType::Deny)
                ->refuses('protected path')));
    }

    public function test_a_retired_revision_refuses_every_tool(): void
    {
        $revision = $this->journal->profileCalled(StartProfileKey::fromString('writer'))->currentRevision;
        $revoked = $this->journal->revokedProfileRevision(StartProfileKey::fromString('writer'), $revision->revision, $revision->id);

        $this->journal->stateOn('Writer', $this->profileState(), fn (StateHandle $profile) => $profile
            ->event($revoked, fn (StateAssert $state) => $state->isLive())
            ->fileEdit('notes.md', fn (StateAssert $state) => $state
                ->replies(ReplyType::Deny)
                ->refuses('was retired')));
    }

    public function test_a_stop_runs_the_stop_script_inside_the_hook_and_replies_from_its_run(): void
    {
        $proposal = TestProposal::of(TestProposal::profile('scripted-writer'));
        $this->journal->actAs('Owner')->savedProfileScript(StartProfileKey::fromString('scripted-writer'), self::STOP_SCRIPT);
        $this->journal->activatedSavedProfile($proposal, 'scripted-writer=1');
        $this->journal->idleAgent('Scribe', 'scripted-writer')->startSession('Scribe', 'Scribe');

        $this->journal->stateOn('Scribe', $this->profileState('Scribe'), fn (StateHandle $profile) => $profile
            ->stop(fn (StateAssert $state) => $state->notifies(AgentText::of('core.stop.script_waits'))));
    }

    private function profileState(string $agent = 'Writer'): ProfileState
    {
        return $this->app->make(StateBuilder::class)->makeAs(
            ProfileState::class,
            new SessionStart($this->journal->sessionCalled($agent)->target),
        );
    }
}
