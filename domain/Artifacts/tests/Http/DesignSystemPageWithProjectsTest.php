<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Commands\ChooseProjectDesignSystem\ChooseProjectDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Http\Resolvers\SystemReader;
use Domain\Artifacts\Tests\Support\SeedsShownSystems;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ProjectsDomain::class)]
#[TestSubject(SystemReader::class)]
final class DesignSystemPageWithProjectsTest extends EngineTestCase
{
    use SeedsShownSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_an_older_project_beyond_the_newest_shows_by_its_name(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person);
        $mine = $this->project('Old shop');

        $this->choose($mine, $id);
        $this->addNewerProjects($mine, 500);

        $uses = $this->get(route('artifacts.show', $id))->inertiaProps('system.uses');
        $labels = array_column($uses, 'label');

        $this->assertContains('Old shop', $labels);
        $this->assertNotContains($mine->id, $labels);
    }

    /**
     * Writes so many projects that are newer than the one given.
     */
    #[WritesRecords('more projects than a test has time to make one by one')]
    private function addNewerProjects(ProjectResource $project, int $count): void
    {
        $record = (array) DB::table('projects')->where('id', $project->id)->first();
        $lastNumber = (int) DB::table('projects')->max('number');
        $copies = [];

        foreach (range(1, $count) as $at) {
            $copies[] = [
                ...$record,
                'id' => strtolower((string) Str::ulid()),
                'number' => $lastNumber + $at,
                'short_name' => "N{$at}",
                'name' => "New shop {$at}",
            ];
        }

        DB::table('projects')->insert($copies);
    }

    private function project(string $name): ProjectResource
    {
        return $this->dispatch(new CreateProjectCommand(CreateProjectData::new($name)));
    }

    private function choose(ProjectResource $project, string $systemId): void
    {
        $data = ChooseSystemData::new($systemId);

        $this->dispatch(new ChooseProjectDesignSystemCommand($project->id, $data));
    }
}
