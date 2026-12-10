<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Projects;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Access\Dtos\TrustedEntryAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\ActorStore;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\States\Data\StackTarget;
use RuntimeException;
use Tests\Deprecated\Support\CountsQueries;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Projects\BuildsCurrentProject;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\NoProject;
use Tests\Deprecated\TestCase;

/**
 * An agent's selection is the project its own row names, read once per request: an agent acting, a target pinned
 * while the journal or a user acts, and the earlier selection given back also when the pinned work throws.
 */
#[TestsMachinery(CurrentProject::class)]
final class CurrentProjectAgentSelectionTest extends TestCase
{
    use BuildsCurrentProject;
    use CountsQueries;
    use RefreshHookDatabase;

    private const string USER = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    private ActorStore $actors;

    private string $projectA;

    private string $projectB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actors = new ActorStore();
        $this->projectA = $this->journal->owner()->createProject('Alpha')->id;
        $this->projectB = $this->journal->createProject('Beta')->id;
        $this->journal->idleAgent('Ada', project: 'Alpha')->idleAgent('Bea', project: 'Beta');
        $this->journal->idleAgent('Lone', project: new NoProject());
    }

    public function test_an_agent_reads_its_project_and_its_choice_is_never_read(): void
    {
        $store = $this->currentProject($this->actors);
        $this->actors->set(ActorReference::of($this->journal->agentCalled('Ada')), $this->agentProjectAuthority());

        $store->select(ProjectSelection::of($this->projectB));

        $this->assertEquals(ProjectSelection::of($this->projectA), $store->selection());
    }

    public function test_an_agent_without_a_project_selects_none_even_when_pinned(): void
    {
        $store = $this->currentProject($this->actors);
        $actor = ActorReference::of($this->journal->agentCalled('Lone'));
        $this->actors->set($actor, $this->agentProjectAuthority());

        $this->assertEquals(ProjectSelection::forUnassignedAgent($actor->id), $store->selection());

        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));
        $inside = $store->forTarget(new StackTarget($actor->id, 'session'), $store->selection(...));

        $this->assertEquals(ProjectSelection::forUnassignedAgent($actor->id), $inside);
        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_an_agents_project_is_read_once_per_request(): void
    {
        $store = $this->currentProject($this->actors);
        $this->actors->set(ActorReference::of($this->journal->agentCalled('Ada')), $this->agentProjectAuthority());
        $store->selection();

        $counts = $this->readCounts($store->selection(...));

        $this->assertSame(0, $counts->queriesRun);
    }

    public function test_the_journal_reads_the_target_agents_project_while_pinned(): void
    {
        $store = $this->currentProject($this->actors);
        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));
        $target = new StackTarget($this->journal->agentCalled('Bea')->id, 'session');

        $inside = $store->forTarget($target, $store->selection(...));

        $this->assertEquals(ProjectSelection::of($this->projectB), $inside);
        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_a_pinned_target_replies_also_under_the_actor_that_raised_the_fact(): void
    {
        $store = $this->currentProject($this->actors);
        $this->actors->set(ActorReference::forUser(self::USER), new OwnerAuthority('web'));
        $store->select(ProjectSelection::of($this->projectA));
        $target = new StackTarget($this->journal->agentCalled('Bea')->id, 'session');

        $inside = $store->forTarget($target, $store->selection(...));

        $this->assertEquals(ProjectSelection::of($this->projectB), $inside);
        $this->assertEquals(ProjectSelection::of($this->projectA), $store->selection());
    }

    public function test_the_previous_selection_comes_back_when_the_pinned_work_throws(): void
    {
        $store = $this->currentProject($this->actors);
        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));
        $target = new StackTarget($this->journal->agentCalled('Ada')->id, 'session');

        $store->within(ProjectSelection::none(), function () use ($store, $target): void {
            try {
                $store->forTarget($target, static function (): never {
                    throw new RuntimeException();
                });
            } catch (RuntimeException) {
                $this->assertEquals(ProjectSelection::none(), $store->selection());
            }
        });

        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    private function agentProjectAuthority(): AuthoritySource
    {
        $authority = $this->createStub(AuthoritySource::class);
        $authority->method('canUseAgentProject')->willReturn(true);

        return $authority;
    }
}
