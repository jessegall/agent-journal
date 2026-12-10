<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Agents\Dtos\AgentText;
use App\Agents\Enums\ActivityType;
use App\Agents\Models\ActivityEntry;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Deprecated\Sessions\Events\SessionSkillsHanded;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\ReadSkillState;
use App\Deprecated\States\RootState;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\TestText;
use Tests\Deprecated\TestCase;

/**
 * The root state on the real engine: at the bottom of every stack, it gives the agent the journal's guide at each
 * session start and again after each compaction, asks the agent at its next hook to read the mandatory skills it was
 * handed, and never finishes.
 */
#[TestsState(RootState::class)]
final class RootStateTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'skill_generations', 'skill_requests'];

    private const string GUIDE = 'core.root.guide';

    private const string START_PROCESS_ONLY = 'core.root.start_process_only';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_the_guide_is_notified_at_the_session_start_and_again_after_each_compaction(): void
    {
        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->sessionStarted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive())
            ->prompt(fn (StateAssert $state) => $state->omitsNotice(self::GUIDE))
            ->contextCompacted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive())
            ->prompt(fn (StateAssert $state) => $state->omitsNotice(self::GUIDE)));
    }

    public function test_a_plain_shell_line_with_a_test_or_a_build_in_it_is_refused_whole(): void
    {
        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->shell('php artisan test', fn (StateAssert $state) => $state->replies(ReplyType::Deny)
                ->refuses(TestText::words(AgentText::of(self::START_PROCESS_ONLY))))
            ->shell('npm run build', fn (StateAssert $state) => $state->replies(ReplyType::Deny))
            ->shell('git status && php artisan test', fn (StateAssert $state) => $state->replies(ReplyType::Deny)));
    }

    public function test_a_validation_a_custom_command_ordinary_work_and_a_line_with_an_unknown_segment_pass_on(): void
    {
        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->shell('phpstan analyse', fn (StateAssert $state) => $state->replies(ReplyType::Delegate))
            ->shell('composer test', fn (StateAssert $state) => $state->replies(ReplyType::Delegate))
            ->shell('git status', fn (StateAssert $state) => $state->replies(ReplyType::Delegate))
            ->shell(
                'mystery-tool && php artisan test',
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            ));
    }

    public function test_at_its_next_prompt_the_agent_is_requested_to_read_the_mandatory_skills_handed_whole(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->refreshSkills();
        $session = $this->journal->sessionCalled('Writer');
        $this->journal->handSkillsTo($session);
        $handed = new SessionSkillsHanded($session->id, (string) $session->skill_generation_id, ['journal'], ['journal']);

        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->event($handed, fn (StateAssert $state) => $state->isLive())
            ->prompt(fn (StateAssert $state) => $state->isLive()));

        $this->journal->stateOn('Writer', $this->readingState(), fn (StateHandle $reading) => $reading
            ->stop(fn (StateAssert $stop) => $stop->replies(ReplyType::Deny)));
    }

    public function test_narration_is_recorded_as_activity(): void
    {
        $driver = new DriverCapability('journal', 'journal/narration-v1', ['onAgentNarrated'], RewriteSupport::NeedsApproval);

        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->repliedFor($driver)
            ->steps([SessionHook::narrated('Building the index.')], fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(ActivityType::Narrated, ActivityEntry::query()->sole()->type);
    }

    private function readingState(): AgentState
    {
        $target = $this->journal->sessionCalled('Writer')->target;

        return $this->app->make(StateBuilder::class)->makeAs(ReadSkillState::class, new SessionStart($target));
    }

    private function rootState(): AgentState
    {
        $writer = $this->journal->agentCalled('Writer');
        $target = new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id);

        return $this->app->make(StateBuilder::class)->makeAs(RootState::class, new SessionStart($target));
    }
}
