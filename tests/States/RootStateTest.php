<?php

declare(strict_types=1);

namespace Tests\States;

use App\Agents\Data\AgentText;
use App\Drivers\Hooks\Enums\AnswerType;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\RootState;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\Support\TestText;
use Tests\TestCase;

/**
 * The root state on the real engine: at the bottom of every stack, it gives the agent the journal's guide at each
 * session start and again after each compaction, and never finishes.
 */
#[TestsState(RootState::class)]
final class RootStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string GUIDE = 'core.root.guide';

    private const string START_PROCESS_ONLY = 'core.root.start_process_only';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_the_guide_is_told_at_the_session_start_and_again_after_each_compaction(): void
    {
        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->sessionStarted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive()));
    }

    public function test_a_plain_shell_line_with_a_test_or_a_build_in_it_is_refused_whole(): void
    {
        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->shell('php artisan test', fn (StateAssert $state) => $state->answers(AnswerType::Deny)
                ->refuses(TestText::words(AgentText::of(self::START_PROCESS_ONLY))))
            ->shell('npm run build', fn (StateAssert $state) => $state->answers(AnswerType::Deny))
            ->shell('git status && php artisan test', fn (StateAssert $state) => $state->answers(AnswerType::Deny)));
    }

    public function test_a_check_a_custom_command_ordinary_work_and_a_line_with_an_unknown_part_pass_on(): void
    {
        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->shell('phpstan analyse', fn (StateAssert $state) => $state->answers(AnswerType::Delegate))
            ->shell('composer test', fn (StateAssert $state) => $state->answers(AnswerType::Delegate))
            ->shell('git status', fn (StateAssert $state) => $state->answers(AnswerType::Delegate))
            ->shell(
                'mystery-tool && php artisan test',
                fn (StateAssert $state) => $state->answers(AnswerType::Delegate),
            ));
    }

    private function rootState(): AgentState
    {
        $writer = $this->journal->agentCalled('Writer');
        $target = new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id);

        return $this->app->make(StateBuilder::class)->makeAs(RootState::class, new SessionStart($target));
    }
}
