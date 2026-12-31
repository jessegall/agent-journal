<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Options\Some;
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
            'tools' => ['org_roles_assign', 'org_goals_create', 'org_ticket_points_hand_in'],
            'tables' => ['ticket_board_teams', 'ticket_board_team_roles'],
        ]);

        $names = $this->app->make(ExtensionAddsReader::class)->namesOf($facts);

        $this->assertSame(
            [
                'pages' => ['Goals', 'New goal', 'Edit goal', 'Goal', 'Round hours'],
                'tools' => ['Assign roles', 'Create goals', 'Hand in ticket points'],
                'tables' => ['Teams', 'Team roles'],
            ],
            $names,
        );
    }

    public function test_one_table_goes_without_the_key_and_an_index_tool_lists(): void
    {
        $facts = ExtensionFacts::from([
            'package' => new Some('acme/box-labels'),
            'tools' => ['boxes_index'],
            'tables' => ['box_labels_print_jobs'],
        ]);

        $names = $this->app->make(ExtensionAddsReader::class)->namesOf($facts);

        $this->assertSame(['List boxes'], $names['tools']);
        $this->assertSame(['Print jobs'], $names['tables']);
    }

    public function test_the_sequences_an_installed_version_lists_are_not_counted_as_tables(): void
    {
        $facts = ExtensionFacts::from([
            'package' => new Some('acme/box-labels'),
            'tables' => ['box_labels_jobs', 'box_labels_jobs_id_seq', 'box_labels_sheets'],
        ]);

        $reader = $this->app->make(ExtensionAddsReader::class);

        $this->assertSame(['Jobs', 'Sheets'], $reader->namesOf($facts)['tables']);
    }
}
