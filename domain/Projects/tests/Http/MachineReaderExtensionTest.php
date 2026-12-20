<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use Domain\Projects\Http\MachineReaderExtension;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(MachineReaderExtension::class)]
final class MachineReaderExtensionTest extends EngineTestCase
{
    use AllowsFolderAgents;

    public function test_the_machine_is_online_until_it_is_silent(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->assertStringContainsString(__('projects.reader.agents_offline'), $this->readerOf($project));

        $this->app->make(FolderWorkQueue::class)->take(ProjectLink::digestOf($this->agentsKeyOf($project)));

        $this->assertStringContainsString(__('projects.reader.agents_online'), $this->readerOf($project));

        $this->travel(16)->seconds();

        $this->assertStringContainsString(__('projects.reader.agents_offline'), $this->readerOf($project));
    }

    /**
     * What the extension adds to the reader of the project, as JSON.
     */
    private function readerOf(Project $project): string
    {
        $reference = RecordReference::to(Project::class, $project->id);
        $reader = RecordReaderData::titled('Journal');

        return $this->app->make(MachineReaderExtension::class)->addTo($reader, $reference)->toJson();
    }
}
