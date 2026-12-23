<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Projects\WorkingFolderReader;
use App\Mcp\ToolIndex;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Instructions\ProjectNamePlaceholder;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Skills\SkillsDomain;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(InstructionComposer::class)]
final class InstructionComposerTest extends EngineTestCase
{
    use EndsStorageWork;
    use SeedsStorage;

    /**
     * The project text.
     */
    private const string PROJECT_TEXT = '# Rules for {{ agent.name }}';

    public function test_the_journal_pieces_come_first_in_key_order_with_nothing_left_to_fill_in(): void
    {
        $text = $this->textFor();

        $this->assertStringStartsWith(self::heading('access'), $text);
        $this->assertLessThan(strpos($text, self::heading('processes')), strpos($text, self::heading('journal')));
        $this->assertStringNotContainsString('{{', $text);
    }

    public function test_only_an_agent_in_a_container_reads_which_folder_of_it_stays(): void
    {
        $this->actor();

        $composer = $this->app->make(InstructionComposer::class);

        $inContainer = $composer->textFor($this->agentOn(StreamJsonDriver::class));
        $onMachine = $composer->textFor($this->agentOn(TerminalDriver::class));

        $this->assertStringContainsString(WorkingFolderReader::SCRATCH_FOLDER, $inContainer);
        $this->assertStringNotContainsString(WorkingFolderReader::SCRATCH_FOLDER, $onMachine);
    }

    public function test_every_tool_the_instructions_name_is_a_tool_of_the_journal(): void
    {
        $this->assertSame([], $this->missingTools());
    }

    public function test_with_every_domain_off_that_can_be_off_no_text_names_a_tool_that_is_gone(): void
    {
        config(['journal.domains' => []]);

        $this->restartDomains();

        $this->app->forgetInstance(ToolIndex::class);

        $this->assertSame([], $this->missingTools());
    }

    public function test_a_domain_adds_its_piece_after_the_journal_and_takes_it_away_when_it_is_off(): void
    {
        $this->assertGreaterThan(
            strpos($this->textFor(), self::heading('shell')),
            strpos($this->textFor(), self::heading('skills')),
        );

        $domains = array_values(array_diff(config('journal.domains'), [SkillsDomain::class]));

        config(['journal.domains' => $domains]);

        $this->restartDomains();

        $this->assertStringNotContainsString(self::heading('skills'), $this->textFor());
    }

    public function test_the_project_files_of_the_agents_driver_come_last_as_they_are(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->agentOn(StreamJsonDriver::class);
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);

        $created = $this->asActor(
            $agent,
            fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)),
        );

        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);

        $confirmData = PreparedCheckoutData::from([
            'commit' => str_repeat('a', 40),
            'branch' => 'main',
        ]);

        $this->confirmCheckout($checkout, $confirmData);

        $docker = $this->agentsDocker();

        $docker->output = "file\n".self::PROJECT_TEXT;

        $text = $this->app->make(InstructionComposer::class)->textFor($agent);

        $lastSection = implode("\n\n", [self::heading('.claude/CLAUDE.md'), self::PROJECT_TEXT]);

        $this->assertStringEndsWith($lastSection, $text);
        $this->assertGreaterThan(strpos($text, self::heading('shell')), strpos($text, self::heading('CLAUDE.md')));
        $this->assertSame('Atlas', $this->app->make(ProjectNamePlaceholder::class)->valueFor($agent)->get());
    }

    public function test_an_agent_without_a_project_gets_no_project_files(): void
    {
        $agent = $this->agentOn(StreamJsonDriver::class);
        $docker = $this->agentsDocker();
        $needle = self::heading('CLAUDE.md');
        $haystack = $this->app->make(InstructionComposer::class)->textFor($agent);

        $this->assertStringNotContainsString(
            $needle,
            $haystack,
        );

        $this->assertSame([], $docker->startedContainers);
    }

    /**
     * A new agent whose driver runs on the driver.
     *
     * @param  class-string<Driver>  $driver
     * @return Actor
     */
    private function agentOn(string $driver): Actor
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $driver::worksInAgentContainer() ? $this->sharedAccountId() : $this->accountId(),
                CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        return $agent;
    }

    /**
     * The tools the instructions of a new actor name that the journal does not have.
     *
     * @return list<string>
     */
    private function missingTools(): array
    {
        preg_match_all('/`([a-z]+(?:_[a-z]+)+)`/', $this->textFor(), $named);

        return array_values(array_diff(array_unique($named[1]), $this->app->make(ToolIndex::class)->names()));
    }

    /**
     * The instructions of a new actor.
     */
    private function textFor(): string
    {
        return $this->app->make(InstructionComposer::class)->textFor($this->actor());
    }

    /**
     * The line that names a piece in the composed text.
     */
    private static function heading(string $key): string
    {
        return implode(' ', ['===', $key, '===']);
    }
}
