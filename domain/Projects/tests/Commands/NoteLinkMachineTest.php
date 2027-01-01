<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Commands\NoteLinkMachine\NoteLinkMachineCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\NoteLinkMachineData;
use Domain\Projects\Events\ProjectLinkMachineNoted;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteLinkMachineCommand::class)]
final class NoteLinkMachineTest extends EngineTestCase
{
    use SeedsLinks;

    private const string FOLDER = '/Users/someone/journal';

    private const string MARK = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string OTHER_MARK = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_a_link_without_a_mark_takes_the_mark_and_the_newest_name(): void
    {
        $project = $this->linkedOn('mac-1.home');

        $this->recordEvents();
        $this->connect($project, 'mac.home');

        $link = $this->linkOn($project, 'mac.home');

        $this->assertSame(self::MARK, $link->machine_mark->get());
        $this->assertRaised(ProjectLinkMachineNoted::class);
    }

    public function test_a_second_connection_from_the_same_machine_changes_nothing(): void
    {
        $project = $this->linkedOn('mac.home');
        $this->connect($project, 'mac.home');

        $this->recordEvents();
        $this->connect($project, 'mac.home');

        $this->assertRaisedTimes(ProjectLinkMachineNoted::class, 0);
    }

    public function test_no_link_takes_a_mark_while_two_machines_hold_the_folder(): void
    {
        $project = $this->linkedOn('mac.home');
        $this->linkAgain($project, 'linux-box');

        $this->connect($project, 'mac.home');

        $this->assertTrue($this->linkOn($project, 'mac.home')->machine_mark->isEmpty());
        $this->assertTrue($this->linkOn($project, 'linux-box')->machine_mark->isEmpty());
    }

    public function test_a_link_takes_no_mark_while_another_projects_link_of_the_folder_is_of_another_machine(): void
    {
        $actor = $this->actor();
        [$first, $firstCode] = $this->waitingProject($actor);
        [$second, $secondCode] = $this->waitingProject($actor, '/projects/second');
        $this->report($first, $firstCode, 'linux-box', self::FOLDER);
        $this->connect($first, 'linux-box', self::OTHER_MARK);
        $this->report($second, $secondCode, 'mac.home', self::FOLDER);

        $this->connect($second, 'mac.home');

        $this->assertTrue($this->linkOn($second, 'mac.home')->machine_mark->isEmpty());
    }

    public function test_a_marked_link_follows_the_name_of_its_machine_alone(): void
    {
        $project = $this->linkedOn('mac-1.home');
        $this->connect($project, 'mac-1.home');

        $this->connect($project, 'linux-box', self::OTHER_MARK);
        $this->assertSame(self::MARK, $this->linkOn($project, 'mac-1.home')->machine_mark->get());

        $this->connect($project, 'mac.home');
        $this->assertSame(self::MARK, $this->linkOn($project, 'mac.home')->machine_mark->get());
    }

    public function test_a_name_another_link_of_the_project_holds_is_not_taken(): void
    {
        $project = $this->linkedOn('mac-1.home');
        $this->connect($project, 'mac-1.home');
        $this->linkAgain($project, 'mac.home', '/Users/someone/other');

        $this->connect($project, 'mac.home');

        $this->assertSame(self::MARK, $this->linkOn($project, 'mac-1.home')->machine_mark->get());
    }

    public function test_linking_the_folder_again_forgets_the_mark(): void
    {
        $project = $this->linkedOn('mac.home');
        $this->connect($project, 'mac.home');

        $this->linkAgain($project, 'mac.home');

        $this->assertTrue($this->linkOn($project, 'mac.home')->machine_mark->isEmpty());
    }

    public function test_another_users_connection_leaves_the_link_as_it_is(): void
    {
        $project = $this->linkedOn('mac.home');

        $this->connect($project, 'mac.home', userId: $this->newActor()->actorId());

        $this->assertTrue($this->linkOn($project, 'mac.home')->machine_mark->isEmpty());
    }

    public function test_a_marked_link_is_known_by_its_mark_and_never_shows_it(): void
    {
        $project = $this->linkedOn('mac-1.home');
        $this->connect($project, 'mac-1.home');
        $userId = $this->linkOn($project, 'mac-1.home')->linked_by_id->get();

        $found = $this->domain(ProjectsApi::class)
            ->findMany(ProjectFilters::all()->withFolderLinks()->only($project->id))
            ->sole();

        $renamed = $found->isLinkedTo(self::FOLDER, $userId, new Some('renamed'), new Some(self::MARK));
        $namesake = $found->isLinkedTo(self::FOLDER, $userId, new Some('mac-1.home'), new Some(self::OTHER_MARK));

        $this->assertTrue($renamed);
        $this->assertFalse($namesake);
        $this->assertStringNotContainsString(self::MARK, json_encode($found->toArray(), JSON_THROW_ON_ERROR));
    }

    /**
     * A project whose folder is linked on the machine of the name.
     */
    private function linkedOn(string $machine): Project
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->report($project, $code, $machine, self::FOLDER);

        return $project;
    }

    /**
     * Links the folder of the machine to the project once more.
     */
    private function linkAgain(Project $project, string $machine, string $folder = self::FOLDER): void
    {
        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $this->report($project, $this->linkCodeOf($project), $machine, $folder);
    }

    /**
     * The code the project's waiting link waits on.
     */
    private function linkCodeOf(Project $project): string
    {
        return $project->fresh()->links()->get()
            ->firstOrFail(static fn (ProjectLink $link): bool => $link->isWaitingOnCode())
            ->oneTimeCode()
            ->get();
    }

    /**
     * Sends what the link script reports.
     */
    private function report(Project $project, string $code, string $machine, string $folder): void
    {
        $data = LinkProjectFolderData::new($code, $machine, $folder);

        $this->dispatch(new LinkProjectFolderCommand($project->id, $data));
    }

    /**
     * Notes a connection from the project's folder, by default of the user who linked it.
     */
    private function connect(Project $project, string $name, string $mark = self::MARK, string $userId = ''): void
    {
        $linker = $userId === '' ? $project->fresh()->links()->firstOrFail()->linked_by_id->get() : $userId;
        $data = NoteLinkMachineData::new(self::FOLDER, $linker, $mark, new Some($name));

        $this->dispatch(new NoteLinkMachineCommand($project->id, $data));
    }

    /**
     * The project's link on the machine of the name.
     */
    private function linkOn(Project $project, string $machine): ProjectLink
    {
        return $project->fresh()->links()->where('machine', $machine)->firstOrFail();
    }
}
