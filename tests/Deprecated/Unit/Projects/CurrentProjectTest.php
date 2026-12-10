<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Projects;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\InboxMemberAuthority;
use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Access\Dtos\TrustedEntryAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\ActorStore;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use PHPUnit\Framework\TestCase;
use Tests\Deprecated\Support\Projects\BuildsCurrentProject;

/**
 * How CurrentProject answers for the journal, a user and no actor; an agent's own project is read in
 * CurrentProjectAgentSelectionTest.
 */
final class CurrentProjectTest extends TestCase
{
    use BuildsCurrentProject;

    private const string PROJECT_A = '01jd8x0g9m3qz6v4k2t7r5w1cc';

    private const string USER = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    private ActorStore $actors;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actors = new ActorStore();
    }

    public function test_the_journal_reads_all_projects_outside_a_pinned_target(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::system(), new TrustedEntryAuthority('engine'));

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

    public function test_a_user_under_owner_authority_reads_every_project(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), new OwnerAuthority('web'));

        $this->assertEquals(ProjectSelection::all(), $store->selection());
    }

    public function test_an_inbox_member_reads_none_whatever_was_selected(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), new InboxMemberAuthority('web'));

        $store->select(ProjectSelection::of(self::PROJECT_A));

        $this->assertEquals(ProjectSelection::none(), $store->selection());
    }

    public function test_a_user_under_another_authority_reads_none(): void
    {
        $store = $this->store();
        $this->actors->set(ActorReference::forUser(self::USER), $this->createStub(AuthoritySource::class));

        $this->assertEquals(ProjectSelection::none(), $store->selection());
    }

    public function test_no_actor_reads_none(): void
    {
        $this->assertEquals(ProjectSelection::none(), $this->store()->selection());
    }

    private function store(): CurrentProject
    {
        return $this->currentProject($this->actors);
    }
}
