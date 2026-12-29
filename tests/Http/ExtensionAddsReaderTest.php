<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Options\Some;
use App\Http\Data\ExtensionAddsData;
use App\Http\Support\ExtensionAddsReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionAddsReader::class)]
final class ExtensionAddsReaderTest extends EngineTestCase
{
    public function test_pages_tools_and_tables_read_as_words(): void
    {
        $facts = ExtensionFacts::from([
            'package' => new Some('acme/ticket-board'),
            'pages' => [
                'Domain\\TicketBoard\\GoalsIndexPage',
                'Domain\\TicketBoard\\GoalNewPage',
                'Domain\\TicketBoard\\GoalEditPage',
                'Domain\\TicketBoard\\GoalShowPage',
                'Domain\\TicketBoard\\ChatGoalsCard',
                'Domain\\TicketBoard\\RoundPage',
            ],
            'pageTitles' => ['Domain\\TicketBoard\\RoundPage' => 'Round hours'],
            'tools' => ['org_roles_assign', 'org_goals_create'],
            'tables' => ['ticket_board_teams', 'ticket_board_team_roles'],
        ]);

        $rows = $this->app->make(ExtensionAddsReader::class)->addsOf($facts);

        $this->assertSame(
            ['Goals, New goal, Edit goal, Goal, Round hours', 'Assign roles, Create goals', 'teams, team roles'],
            array_map(static fn (ExtensionAddsData $row): string => $row->what, $rows),
        );

        $this->assertSame(5, $rows[0]->count);
    }

    public function test_a_long_list_folds_after_eight_names_and_one_table_goes_without_the_key(): void
    {
        $tools = array_map(static fn (int $number): string => "box{$number}_print", range(1, 11));

        $facts = ExtensionFacts::from([
            'package' => new Some('acme/box-labels'),
            'tools' => $tools,
            'tables' => ['box_labels_print_jobs'],
        ]);

        [$toolRow, $tableRow] = $this->app->make(ExtensionAddsReader::class)->addsOf($facts);

        $this->assertSame(11, $toolRow->count);
        $this->assertSame(7, substr_count($toolRow->what, ', '));
        $this->assertCount(3, $toolRow->folded);
        $this->assertSame('print jobs', $tableRow->what);
        $this->assertSame([], $tableRow->folded);
    }

    public function test_the_sequences_an_installed_version_lists_are_not_counted_as_tables(): void
    {
        $facts = ExtensionFacts::from([
            'package' => new Some('acme/box-labels'),
            'tables' => ['box_labels_jobs', 'box_labels_jobs_id_seq', 'box_labels_sheets'],
        ]);

        $reader = $this->app->make(ExtensionAddsReader::class);

        [$tableRow] = $reader->addsOf($facts);

        $this->assertSame(2, $tableRow->count);
        $this->assertSame('jobs, sheets', $tableRow->what);
    }
}
