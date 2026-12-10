<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\Events\SkillRead;
use App\Deprecated\Skills\Events\SkillReadRequested;
use App\Deprecated\Skills\Models\SkillReadEntry;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\States\ReadSkillState;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\States\ToolWorkRootState;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Fixtures\Hooks\ListedCommandParser;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The read skill state on the real engine: pushed empty it asks nothing; an ask puts skills on its list, a read takes
 * one off, a skill the driver loaded whole is recorded as read, and it ends when the list is empty; five finished tool uses later it refuses changes naming only the skills
 * still to read, but never a read, and its first refused stop passes the next one.
 */
#[TestsState(ReadSkillState::class)]
final class ReadSkillStateTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'skill_generations', 'skill_reads'];

    private AgentSession $session;

    private AgentState $reading;

    /**
     * The moment of the next ask or read, counted up so each comes after the one before.
     */
    private int $moment = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->scoped(ShellCommandParser::class, fn () => new ListedCommandParser());
        $this->journal->owner()->agent('Writer');
        $this->session = $this->journal->sessionOf('Writer');
        $this->reading = $this->app->make(StateBuilder::class)->makeAs(ReadSkillState::class, new SessionStart($this->session->target));
        $this->journal->pushState('Writer', $this->reading);
    }

    public function test_a_late_copy_of_a_fulfilled_request_requests_nothing_and_a_new_request_needs_its_read(): void
    {
        $first = $this->requested('alpha');
        $late = $this->readOf($this->session->id, 'alpha', 0);

        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->event($first, fn (StateAssert $state) => $state->where('skillKeys', ['alpha']))
            ->event($late, fn (StateAssert $state) => $state->where('skillKeys', ['alpha']))
            ->event($this->read('alpha'), fn (StateAssert $state) => $state->where('skillKeys', []))
            ->event($first, fn (StateAssert $state) => $state->where('skillKeys', [])));

        $root = new ToolWorkRootState(new SessionStart($this->session->target));
        $fresh = $this->requested('alpha');

        $this->journal
            ->stateOn('Writer', $root, fn (StateHandle $state) => $state
                ->event($fresh, fn (StateAssert $stack) => $stack->pushed($this->reading)))
            ->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
                ->steps([], fn (StateAssert $state) => $state->where('skillKeys', ['alpha'])->isLive()));
    }

    public function test_pushed_empty_it_stays_live_requests_nothing_and_refuses_nothing(): void
    {
        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->fileEdit(
                'app/Thing.php',
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            )
            ->stop(fn (StateAssert $state) => $state
                ->replies(ReplyType::Delegate)
                ->isLive()));
    }

    public function test_an_request_puts_its_skills_on_the_list_once_each_in_the_order_requested(): void
    {
        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->steps([$this->requested('alpha', 'beta')], fn (StateAssert $state) => $state
                ->where('skillKeys', ['alpha', 'beta'])
                ->where('hasBeenRequested', true))
            ->steps([$this->requested('beta', 'gamma')], fn (StateAssert $state) => $state
                ->where('skillKeys', ['alpha', 'beta', 'gamma'])));
    }

    public function test_a_handed_skill_the_driver_loaded_whole_is_recorded_and_comes_off_the_list(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->refreshSkills();
        $this->journal->handSkillsTo($this->session);

        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->steps([$this->requested('journal', 'journal-tasks')], fn (StateAssert $state) => $state
                ->where('skillKeys', ['journal', 'journal-tasks']))
            ->steps([SessionHook::skillLoaded('journal')], fn (StateAssert $state) => $state
                ->where('skillKeys', ['journal-tasks'])));
    }

    public function test_a_replayed_request_changes_nothing_and_a_new_skill_starts_a_fresh_budget(): void
    {
        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->steps(
                [$this->requested('alpha'), SessionHook::toolFinished(), SessionHook::toolFinished('pwd')],
                fn (StateAssert $state) => $state->where('toolUses', 2),
            )
            ->steps([$this->requested('alpha')], fn (StateAssert $state) => $state->where('toolUses', 2))
            ->steps([$this->requested('beta')], fn (StateAssert $state) => $state->where('toolUses', 0)));
    }

    public function test_a_read_takes_only_its_skill_off_and_an_empty_list_ends_the_state(): void
    {
        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->steps([$this->requested('alpha', 'beta'), $this->read('alpha')], fn (StateAssert $state) => $state
                ->where('skillKeys', ['beta'])
                ->isLive())
            ->steps([$this->read('beta')], fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_read_or_an_request_of_another_session_does_not_reach_it(): void
    {
        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading->steps(
            [
                new SkillReadRequested('another-session', ['alpha'], 'ask-other', 1),
                $this->readOf('another-session', 'alpha', 2),
            ],
            fn (StateAssert $state) => $state->where('skillKeys', []),
        ));
    }

    public function test_once_five_tool_uses_are_spent_changes_are_refused_naming_only_the_skills_to_read(): void
    {
        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->steps([$this->requested('alpha', 'beta'), $this->read('alpha')], fn (StateAssert $s) => $s->isLive())
            ->fileEdit(
                'app/Thing.php',
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            )
            ->steps(
                [
                    SessionHook::toolFinished(),
                    SessionHook::toolFinished('pwd'),
                    SessionHook::toolFinished('ls'),
                    SessionHook::toolFinished('date'),
                    SessionHook::toolFinished('whoami'),
                    SessionHook::fileEdit('app/Thing.php'),
                ],
                fn (StateAssert $state) => $state
                    ->where('toolUses', 5)
                    ->replies(ReplyType::Deny)
                    ->refuses('beta'),
            )
            ->shell(
                'composer update',
                fn (StateAssert $state) => $state->replies(ReplyType::Deny),
            )
            ->shell(
                'git status',
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            )
            ->shell(
                'rm -rf x',
                fn (StateAssert $state) => $state->replies(ReplyType::Deny),
            )
            ->steps([$this->read('beta')], fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_stop_with_skills_unread_is_refused_once_and_passes_right_after_the_refusal(): void
    {
        $this->journal->stateOn('Writer', $this->reading, fn (StateHandle $reading) => $reading
            ->steps([$this->requested('alpha'), SessionHook::stop()], fn (StateAssert $state) => $state
                ->replies(ReplyType::Deny)
                ->refuses('alpha'))
            ->stopAfterRefusal(
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            ));
    }

    private function requested(string ...$keys): SkillReadRequested
    {
        return new SkillReadRequested($this->session->id, array_values($keys), 'ask-'.++$this->moment, $this->moment);
    }

    private function read(string $key): SkillRead
    {
        return $this->readOf($this->session->id, $key, ++$this->moment);
    }

    private function readOf(string $sessionId, string $key, int $moment): SkillRead
    {
        $entry = new RecordIdentity(SkillReadEntry::linkType(), (string) Str::ulid());
        $agent = ActorReference::forAgent($this->session->agent_id);
        $origin = ChangeOrigin::of($entry->id, $entry, CarbonImmutable::now(), $agent);

        return new SkillRead($sessionId, $key, ReadEvidence::FullFileRead, $moment, $origin);
    }
}
