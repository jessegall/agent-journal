<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\States;

use App\Drivers\Hooks\Enums\ReplyType;
use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use Domain\Documents\Events\DocumentClosed;
use Domain\Documents\Events\DocumentDraftSaved;
use Domain\Documents\Events\DraftKept;
use Domain\Documents\Support\States\EditDocumentState;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * An agent's open draft holds its stop once, follows only its own draft's facts, and ends when that draft is closed
 * or kept for repair; a fact about an older draft never ends it.
 */
#[TestsState(EditDocumentState::class)]
final class EditDocumentStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = [
        'agent_stacks',
        'shell_receipts',
    ];

    private const string DRAFT = '01m8tm0draft000000000000001';

    private const string OLDER_DRAFT = '01m8tm0draft000000000000000';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->pushState('Writer', $this->editing());
    }

    public function test_a_stop_is_held_once_while_the_draft_is_open(): void
    {
        $this->journal->stateOn('Writer', $this->editing(), fn (StateHandle $editing) => $editing
            ->stop(fn (StateAssert $state) => $state->replies(ReplyType::Deny))
            ->stopAfterRefusal(fn (StateAssert $state) => $state->replies(ReplyType::Delegate)));
    }

    public function test_an_older_drafts_close_leaves_it_open_and_its_close_ends_it(): void
    {
        $this->journal->stateOn('Writer', $this->editing(), fn (StateHandle $editing) => $editing
            ->event(new DocumentDraftSaved('document', 4, self::OLDER_DRAFT), fn (StateAssert $state) => $state->isLive())
            ->event(new DocumentClosed('document', 7, 2, self::OLDER_DRAFT), fn (StateAssert $state) => $state->isLive())
            ->event(new DocumentClosed('document', 7, 2, self::DRAFT), fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_draft_kept_for_repair_ends_it(): void
    {
        $this->journal->stateOn('Writer', $this->editing(), fn (StateHandle $editing) => $editing
            ->event(new DraftKept(self::OLDER_DRAFT, 'document', 'kept'), fn (StateAssert $state) => $state->isLive())
            ->event(new DraftKept(self::DRAFT, 'document', 'kept'), fn (StateAssert $state) => $state->isFinished()));
    }

    private function editing(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(new DocumentEditStart(self::DRAFT, 7, 1));
    }
}
