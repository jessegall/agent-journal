<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Instructions;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Instructions\Exceptions\InstructionRefused;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Instructions\ImportExpander;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Drivers\SeenDocker;

#[Tests(ImportExpander::class)]
final class ImportExpanderTest extends EngineTestCase
{
    use EndsStorageWork;
    use SeedsStorage;

    public function test_an_import_is_read_relative_to_the_file_that_holds_it_and_replaced_by_its_text(): void
    {
        $actor = $this->actor();
        $docker = $this->readyCheckout();
        $format = new ClaudeAccountProvider()->instructionFiles();

        $docker->containerOutputs = [...array_fill(0, count($docker->startedContainers), ''), "file\nInside"];

        $source = implode("\n", ['See', '@guide.md']);
        $text = $this->app->make(ImportExpander::class)->expand($actor, $format, '.claude/CLAUDE.md', $source);
        $reader = end($docker->startedContainers);

        $this->assertSame(implode("\n", ['See', 'Inside']), $text);
        $this->assertSame('.claude/guide.md', $reader->environment->valueOf('FILE')->get());
        $this->assertSame('yes', $reader->environment->valueOf('IMPORTED')->get());
        $this->assertSame(implode("\n", $format->privateFiles), $reader->environment->valueOf('PRIVATE_FILES')->get());
    }

    public function test_text_in_code_and_a_program_without_imports_stay_as_they_are(): void
    {
        $actor = $this->actor();
        $docker = $this->readyCheckout();
        $started = count($docker->startedContainers);
        $expander = $this->app->make(ImportExpander::class);
        $claude = new ClaudeAccountProvider()->instructionFiles();
        $codex = new CodexAccountProvider()->instructionFiles();
        $text = implode("\n", ['Run `@scripts/build`', '```', '@guide.md', '```']);

        $this->assertSame($text, $expander->expand($actor, $claude, 'CLAUDE.md', $text));
        $this->assertSame('@guide.md', $expander->expand($actor, $codex, 'AGENTS.md', '@guide.md'));
        $this->assertCount($started, $docker->startedContainers);
    }

    public function test_an_import_of_a_private_file_outside_the_folder_or_of_itself_is_refused_with_its_chain(): void
    {
        $actor = $this->actor();

        $this->readyCheckout();

        $expander = $this->app->make(ImportExpander::class);
        $format = new ClaudeAccountProvider()->instructionFiles();

        $this->assertThrows(
            fn () => $expander->expand($actor, $format, 'CLAUDE.md', 'See @../secrets.md'),
            InstructionRefused::class,
        );

        $this->assertThrows(
            fn () => $expander->expand($actor, $format, 'CLAUDE.md', 'See @CLAUDE.local.md'),
            InstructionRefused::class,
        );

        $this->expectExceptionObject(InstructionRefused::importRefused([
            'CLAUDE.md',
            '.claude/../CLAUDE.local.md',
        ], __('core.instructions.import_reason.private')));

        $expander->expand($actor, $format, 'CLAUDE.md', 'See @.claude/../CLAUDE.local.md');
    }

    /**
     * A ready project with the signed-in actor's prepared checkout of its own folder, and the agents' Docker.
     */
    private function readyCheckout(): SeenDocker
    {
        $project = $this->readyProject();
        $data = CreateProjectCheckoutData::from(FolderMode::ProjectFolder);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);

        $confirmData = PreparedCheckoutData::from([
            'commit' => str_repeat('a', 40),
            'branch' => 'main',
        ]);

        $this->confirmCheckout($checkout, $confirmData);

        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        return $docker;
    }
}
