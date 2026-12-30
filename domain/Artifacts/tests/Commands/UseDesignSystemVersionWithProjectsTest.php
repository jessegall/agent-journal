<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\ChooseProjectDesignSystem\ChooseProjectDesignSystemCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Data\UseSystemVersionData;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ProjectsDomain::class)]
#[TestSubject(UseDesignSystemVersionCommand::class)]
final class UseDesignSystemVersionWithProjectsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_the_page_counts_every_project_that_chose_it(): void
    {
        [, $id] = $this->chosenByManyProjects();

        $gone = trans_choice('artifacts.system.used_by', 1, ['count' => 1]);

        $this->get(route('artifacts.show', $id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('system.uses', 504)
            ->where('system.uses.0.label', __('artifacts.system.of_journal'))
            ->where('system.uses.502.label', $gone));
    }

    public function test_every_project_that_chose_it_moves_and_gets_the_yes_with_one_read_of_projects_a_part(): void
    {
        [$owner, $id] = $this->chosenByManyProjects();

        $this->publishNewRules($owner, $id, 1);

        $reads = $this->queriesOn('projects', fn () => $this->dispatch(
            new UseDesignSystemVersionCommand($id, UseSystemVersionData::new(2)),
        ));

        $this->assertCount(2, $reads);

        $this->dispatch(new ApproveDesignSystemRulesCommand($id, ApproveRulesData::new(2)));

        $chosen = ArtifactSystemChoice::query()->forSystem($id);

        $this->assertSame(502, (clone $chosen)->where('version', 2)->where('rules_version', 2)->count());
        $this->assertSame(1, $this->choiceOf('project:gone')?->version);
        $this->assertSame(1, $this->choiceOf('project:elsewhere')?->version);
    }

    /**
     * A system chosen for the journal and by more projects than one part holds, the last ones in the second part, with a
     * choice of a deleted project and one of another artifact beside them.
     *
     * @return array{Actor, string}
     */
    private function chosenByManyProjects(): array
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));
        $this->dispatch(new ChooseProjectDesignSystemCommand($project->id, ChooseSystemData::new($id)));

        $this->chooseForCopies($project->id, 500);

        $this->choiceWithout('project:gone', $id);
        $this->choiceWithout('project:elsewhere', $this->artifactOf($owner)->id);

        return [$owner, $id];
    }

    /**
     * Makes so many more projects like the one given, each with the choice the given one has.
     */
    #[WritesRecords('more projects than a command makes in the time of a test')]
    private function chooseForCopies(string $projectId, int $count): void
    {
        $project = (array) DB::table('projects')->where('id', $projectId)->first();

        $choice = (array) DB::table('artifact_system_choices')
            ->where('scope', ArtifactSystemChoice::scopeOfProject($projectId))->first();

        $projects = [];
        $choices = [];

        foreach (range(1, $count) as $at) {
            $copy = strtolower((string) Str::ulid());

            $projects[] = [
                ...$project,
                'id' => $copy,
                'number' => $project['number'] + $at,
                'short_name' => "P{$at}",
            ];

            $choices[] = [
                ...$choice,
                'id' => strtolower((string) Str::ulid()),
                'scope' => ArtifactSystemChoice::scopeOfProject($copy),
            ];
        }

        DB::table('projects')->insert($projects);
        DB::table('artifact_system_choices')->insert($choices);
    }

    /**
     * A choice of a system for a project that is not there.
     */
    #[WritesRecords('a choice of a project that was deleted, which no command makes')]
    private function choiceWithout(string $scope, string $systemId): void
    {
        $choice = (array) DB::table('artifact_system_choices')
            ->where('scope', ArtifactSystemChoice::JOURNAL)->first();

        DB::table('artifact_system_choices')->insert([
            ...$choice,
            'id' => strtolower((string) Str::ulid()),
            'scope' => $scope,
            'artifact_id' => $systemId,
        ]);
    }
}
