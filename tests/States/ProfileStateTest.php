<?php

declare(strict_types=1);

namespace Tests\States;

use App\Drivers\Hooks\Enums\ReplyType;
use App\Sessions\States\ProfileState;
use App\Sessions\Support\StartProfileKey;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The profile state at the bottom of the stack passes a file change its frozen profile grants, refuses one it does not
 * with the reason, and once the session's revision is retired refuses every tool.
 */
#[TestsState(ProfileState::class)]
final class ProfileStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->agent('Writer');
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
        $revision = $this->journal->profileCalled(StartProfileKey::fromString('agent'))->currentRevision;
        $revoked = $this->journal->revokedProfileRevision(StartProfileKey::fromString('agent'), $revision->revision, $revision->id);

        $this->journal->stateOn('Writer', $this->profileState(), fn (StateHandle $profile) => $profile
            ->event($revoked, fn (StateAssert $state) => $state->isLive())
            ->fileEdit('notes.md', fn (StateAssert $state) => $state
                ->replies(ReplyType::Deny)
                ->refuses('was retired')));
    }

    private function profileState(): ProfileState
    {
        return $this->app->make(StateBuilder::class)->makeAs(
            ProfileState::class,
            new SessionStart($this->journal->sessionCalled('Writer')->target),
        );
    }
}
