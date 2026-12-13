<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Instructions\ProjectNamePlaceholder;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\Skills\SkillsDomain;

#[EngineTest(InstructionComposer::class)]
final class InstructionComposerTest extends EngineTestCase
{
    use SeedsStorage;

    private const string PROJECT_TEXT = '# Rules for {{ agent.name }}';

    public function test_the_journal_pieces_come_first_in_key_order_with_the_tools_filled_in(): void
    {
        $text = $this->textFor();

        $this->assertStringStartsWith(self::heading('access'), $text);
        $this->assertLessThan(strpos($text, self::heading('processes')), strpos($text, self::heading('journal')));
        $this->assertStringNotContainsString('{{', $text);
        $this->assertStringContainsString(implode(' ', ['-', JournalServer::toolNames()[0]]), $text);
    }

    public function test_a_domain_adds_its_piece_after_the_journal_and_takes_it_away_when_it_is_off(): void
    {
        $this->assertGreaterThan(strpos($this->textFor(), self::heading('shell')), strpos($this->textFor(), self::heading('skills')));

        $domains = array_values(array_diff(config('journal.domains'), [SkillsDomain::class]));

        config(['journal.domains' => $domains]);

        $this->app->forgetInstance(DomainRegistry::class);

        $this->assertStringNotContainsString(self::heading('skills'), $this->textFor());
    }

    public function test_the_project_files_of_the_agents_program_come_last_as_they_are(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->agentOn(StreamJsonDriver::class);
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $created = $this->asActor($agent, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $confirmData = ConfirmProjectCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->dispatch(new ConfirmProjectCheckoutCommand($project->id, $checkout->id, $checkout->operation_id, $checkout->generation, $confirmData));

        $docker = $this->agentsDocker();

        $docker->output = "file\n".self::PROJECT_TEXT."\n";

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

        $this->assertStringNotContainsString(self::heading('CLAUDE.md'), $this->app->make(InstructionComposer::class)->textFor($agent));
        $this->assertSame([], $docker->startedContainers);
    }

    /**
     * A new agent whose program runs on the driver.
     *
     * @param  class-string<Driver>  $driver
     */
    private function agentOn(string $driver): Actor
    {
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => $driver,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        return $agent;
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
