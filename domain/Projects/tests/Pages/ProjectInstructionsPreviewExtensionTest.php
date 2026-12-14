<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Instructions\ProjectInstructionsPreviewExtension;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[Tests(ProjectInstructionsPreviewExtension::class)]
final class ProjectInstructionsPreviewExtensionTest extends EngineTestCase
{
    use SeedsStorage;

    private const string RULES = "#Rules\n";

    public function test_a_project_file_in_an_agents_preview_can_be_edited_with_the_text_it_was_opened_with(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $created = $this->asActor($agent, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $confirmData = ConfirmProjectCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->dispatch(new ConfirmProjectCheckoutCommand($project->id, $checkout->id, $checkout->operation_id, $checkout->generation, $confirmData));

        $docker = $this->agentsDocker();

        $docker->output = "file\n".self::RULES;

        $seenHash = hash('sha256', self::RULES);

        $this->get("/instructions?agent={$agent->getKey()}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('preview', fn (AssertableInertia $reload) => $reload
                ->where('preview.pieces', fn (Collection $pieces): bool => $pieces->contains(static fn (array $piece): bool => $piece['key'] === 'CLAUDE.md'
                    && $piece['action']['dialog'] === 'projects.instructions.CLAUDE.md'))
                ->where('preview.forms.0.fields.0.value', self::RULES)
                ->where('preview.forms.0.url', fn (string $url): bool => str_contains($url, $seenHash))));
    }
}
