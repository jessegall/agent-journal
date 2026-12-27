<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plugins\Commands\GiveFindings\GiveFindingsCommand;
use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\GivenFindingReader;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsFindings;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Override;
use Tests\Support\Attributes\CommandTest;

#[RequiresOptionalDomain(TasksDomain::class)]
#[CommandTest(GiveFindingsCommand::class)]
final class GiveFindingsTest extends PluginPageTestCase
{
    use SeedsFindings;

    private PluginCheckRun $run;

    private Actor $agent;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->run = $this->runWithFindings($this->choiceWithRules());
        $this->agent = $this->agentActor();
    }

    public function test_the_findings_of_a_rule_become_one_task_with_their_lines_and_how_to_repair_them(): void
    {
        $this->give(new FindingFilter(['inline-note']));

        $task = Task::query()->sole();

        $this->assertSame('Repair them', $task->title);
        $this->assertSame($this->agent->actorId(), $task->holder_actor_id->get());
        $this->assertStringContainsString('## Inline note', $task->brief->get());
        $this->assertStringContainsString('Give it lines of its own.', $task->brief->get());
        $this->assertStringContainsString('example-words', $task->brief->get());
        $this->assertStringContainsString('- `src/Order.php`: 5, 11', $task->brief->get());
        $this->assertStringContainsString('- `src/Basket.php`: 2', $task->brief->get());
        $this->assertStringContainsString($this->run->id, $task->brief->get());
        $this->assertStringNotContainsString('Short if', $task->brief->get());
    }

    public function test_only_the_picked_files_are_given_and_each_can_get_a_task_of_its_own(): void
    {
        $this->give(new FindingFilter(), ['src/Order.php']);

        $this->assertStringNotContainsString('src/Basket.php', Task::query()->sole()->brief->get());

        $this->give(new FindingFilter(['inline-note']), isPerFile: true);

        $this->assertSame(
            ['Repair them', 'Repair them · Basket.php', 'Repair them · Order.php'],
            Task::query()->orderBy('title')->pluck('title')->all(),
        );
    }

    public function test_a_file_an_agent_has_a_task_about_shows_it_until_the_task_ends(): void
    {
        $this->give(new FindingFilter(), ['src/Order.php']);

        $address = route('plugins.checks.show', [$this->run->plugin_id, $this->run->id, 'view' => 'files']);
        $files = $this->get($address)->inertiaProps('findings.files');

        $this->assertSame(Task::query()->sole()->number, $files[0]['task']['number']);
        $this->assertSame($this->agent->name(), $files[0]['task']['holder']);
        $this->assertNull($files[1]['task']);
    }

    public function test_nothing_left_and_too_many_files_are_refused(): void
    {
        $this->assertThrows(fn () => $this->give(new FindingFilter(['unknown'])), PluginRefused::class);

        $this->run->addFindings(array_map(
            static fn (int $number): ReportedFinding => new ReportedFinding('inline-note', "src/File{$number}.php", 1),
            range(0, GivenFindingReader::TASKS_LIMIT),
        ));

        $this->assertThrows(fn () => $this->give(new FindingFilter(), isPerFile: true), PluginRefused::class);
        $this->assertDatabaseCount('tasks', 0);
    }

    /**
     * Gives the findings to the agent.
     *
     * @param  FindingFilter  $filter
     * @param  list<string>  $paths
     * @param  bool  $isPerFile
     */
    private function give(FindingFilter $filter, array $paths = [], bool $isPerFile = false): void
    {
        $data = GiveFindingsData::new(
            'Repair them',
            $this->agent->actorId(),
            $isPerFile,
            $filter,
            $paths,
            [],
        );

        $this->dispatch(new GiveFindingsCommand($this->run->plugin_id, $this->run->id, $data));
    }
}
