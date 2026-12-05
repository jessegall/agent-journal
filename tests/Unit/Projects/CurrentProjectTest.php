<?php

declare(strict_types=1);

namespace Tests\Unit\Projects;

use App\Access\Contracts\AuthoritySource;
use App\Access\Contracts\JournalAdmission;
use App\Access\Dtos\InboxMemberAuthority;
use App\Access\Dtos\OwnerAuthority;
use App\Access\Dtos\TrustedEntryAuthority;
use App\Actors\ActorReference;
use App\Actors\ActorStore;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\CurrentProject;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Dtos\ProjectSelection;
use App\States\Data\StackTarget;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Projects\BuildsCurrentProject;

/**
 * Each row of how CurrentProject answers, by who acts, and a pinned target that is given back also on a throw.
 */
final class CurrentProjectTest extends TestCase
{
    use BuildsCurrentProject;

    public const string AGENT_OF_A = '01jd8x0g9m3qz6v4k2t7r5w1ca';

    public const string AGENT_OF_B = '01jd8x0g9m3qz6v4k2t7r5w1cb';

    public const string PROJECT_A = '01jd8x0g9m3qz6v4k2t7r5w1cc';

    public const string PROJECT_B = '01jd8x0g9m3qz6v4k2t7r5w1cd';

    public const string AGENT_WITHOUT_PROJECT = '01jd8x0g9m3qz6v4k2t7r5w1cf';

    private const string USER = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    private ActorStore $actors;

    /**
     * How often the fake directory was asked for an agent's project.
     */
    private int $projectReads = 0;

    private bool $admitsUser = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actors = new ActorStore();
    }

    public function test_an_agent_reads_its_project_and_its_choice_is_never_read(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forAgent(self::AGENT_OF_A), $this->agentProjectAuthority());

        $store->select(ProjectSelection::of(self::PROJECT_B));

        $this->assertEquals(ProjectSelection::of(self::PROJECT_A), $store->selection());
    }

    public function test_an_agent_without_a_project_selects_none_even_when_pinned(): void
    {
        $store = $this->store();
        $actor = ActorReference::forAgent(self::AGENT_WITHOUT_PROJECT);
        $this->actors->set($actor, $this->agentProjectAuthority());

        $this->assertEquals(ProjectSelection::forUnassignedAgent($actor->id), $store->selection());

        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));
        $inside = $store->forTarget(new StackTarget($actor->id, 'session'), $store->selection(...));

        $this->assertEquals(ProjectSelection::forUnassignedAgent($actor->id), $inside);
        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_an_agents_project_is_read_once_per_request(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forAgent(self::AGENT_OF_A), $this->agentProjectAuthority());

        $store->selection();
        $store->selection();

        $this->assertSame(1, $this->projectReads);

        $store->forgetAgentProject(self::AGENT_OF_A);
        $store->selection();

        $this->assertSame(2, $this->projectReads);
    }

    public function test_the_journal_reads_all_projects_outside_a_pinned_target(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));

        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_the_journal_reads_the_target_agents_project_while_pinned(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));

        $inside = $store->forTarget(
            new StackTarget(self::AGENT_OF_B, 'session'),
            fn (): ProjectSelection => $store->selection(),
        );

        $this->assertEquals(ProjectSelection::of(self::PROJECT_B), $inside);
        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_a_pinned_target_replies_also_under_the_actor_that_raised_the_fact(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), new OwnerAuthority('web'));
        $store->select(ProjectSelection::of(self::PROJECT_A));

        $inside = $store->forTarget(
            new StackTarget(self::AGENT_OF_B, 'session'),
            fn (): ProjectSelection => $store->selection(),
        );

        $this->assertEquals(ProjectSelection::of(self::PROJECT_B), $inside);
        $this->assertEquals(ProjectSelection::of(self::PROJECT_A), $store->selection());
    }

    public function test_the_earlier_selection_comes_back_when_the_pinned_work_throws(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));

        $store->within(ProjectSelection::none(), function () use ($store): void {
            try {
                $store->forTarget(new StackTarget(self::AGENT_OF_A, 'session'), function (): never {
                    throw new RuntimeException();
                });
            } catch (RuntimeException) {
                $this->assertEquals(ProjectSelection::none(), $store->selection());
            }
        });

        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_an_owner_reads_the_selected_project_else_all(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), new OwnerAuthority('web'));

        $this->assertEquals(ProjectSelection::all(), $store->selection());

        $store->select(ProjectSelection::of(self::PROJECT_A));

        $this->assertEquals(ProjectSelection::of(self::PROJECT_A), $store->selection());
    }

    public function test_a_user_the_admission_admits_is_an_owner(): void
    {
        $this->admitsUser = true;
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), $this->createStub(AuthoritySource::class));

        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_an_inbox_member_reads_none_whatever_was_selected(): void
    {
        $this->admitsUser = true;
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), new InboxMemberAuthority('web'));

        $store->select(ProjectSelection::of(self::PROJECT_A));

        $this->assertEquals(ProjectSelection::none(), $store->selection());
    }

    public function test_a_user_the_admission_refuses_reads_none(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), $this->createStub(AuthoritySource::class));

        $this->assertEquals(ProjectSelection::none(), $store->selection());
    }

    public function test_no_actor_reads_none(): void
    {
        $this->assertEquals(ProjectSelection::none(), $this->store()->selection());
    }

    private function agentProjectAuthority(): AuthoritySource
    {
        $authority = $this->createStub(AuthoritySource::class);
        $authority->method('canUseAgentProject')->willReturn(true);

        return $authority;
    }

    private function store(): CurrentProject
    {
        $admission = $this->createStub(JournalAdmission::class);
        $admission->method('admits')->willReturnCallback(fn (): bool => $this->admitsUser);

        return $this->currentProject($this->actors, $this->agentProjects(), $admission);
    }

    private function agentProjects(): AgentProjects
    {
        return new class($this->projectReads) implements AgentProjects
        {
            public function __construct(private int &$reads) {}

            public function projectOf(string $agentId): ProjectOwner
            {
                $this->reads++;

                return [
                    CurrentProjectTest::AGENT_OF_A => ProjectOwner::ofProject(CurrentProjectTest::PROJECT_A),
                    CurrentProjectTest::AGENT_OF_B => ProjectOwner::ofProject(CurrentProjectTest::PROJECT_B),
                    CurrentProjectTest::AGENT_WITHOUT_PROJECT => ProjectOwner::global(),
                ][$agentId];
            }

            public function projectsOf(array $agentIds): array
            {
                $this->reads++;

                return array_combine($agentIds, array_map($this->projectOf(...), $agentIds));
            }
        };
    }
}
