<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dashboards;

use Domain\Plugins\Dashboards\Dashboard;
use Domain\Plugins\Dashboards\DashboardReader;
use Domain\Plugins\Exceptions\DashboardRefused;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DashboardReader::class)]
final class DashboardReaderTest extends EngineTestCase
{
    private const array TABLE = [
        'type' => 'table',
        'title' => 'Files',
        'columns' => [
            ['key' => 'file', 'label' => 'File', 'type' => 'path'],
            ['key' => 'sins', 'label' => 'Sins', 'type' => 'number'],
            ['key' => 'changed', 'label' => 'Changed', 'type' => 'date'],
            ['key' => 'by', 'label' => 'By'],
        ],
        'rows' => [
            [
                'file' => 'app/Orders/OrderTotals.php',
                'sins' => 3,
                'changed' => '2026-12-22',
                'by' => '',
                'open' => 'rule/twin',
            ],
            ['file' => 'app/Checkout/CartTotals.php', 'sins' => null],
        ],
        'sortable' => false,
    ];

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function blocks(): array
    {
        return [
            'a number' => [
                ['type' => 'number', 'label' => 'Sins', 'value' => 1511, 'tone' => 'danger', 'note' => '84 rules'],
            ],
            'a number that counts from a day' => [
                ['type' => 'number', 'label' => 'New', 'value' => 14, 'since' => '2026-12-23'],
            ],
            'a number without a value' => [['type' => 'number', 'label' => 'Oldest']],
            'bars' => [['type' => 'bars', 'title' => 'Most common', 'order' => 'given', 'items' => [
                ['label' => 'divergent-twin', 'value' => 130, 'note' => '88 files', 'open' => 'rule/twin'],
                ['label' => 'prop-drilling', 'value' => 0.5],
            ]]],
            'progress' => [['type' => 'progress', 'items' => [
                ['label' => 'Rules on', 'value' => 84, 'of' => 91, 'tone' => 'warn', 'open' => 'overview'],
            ]]],
            'a table' => [self::TABLE],
            'a number over time' => [
                ['type' => 'trend', 'title' => 'Sins', 'of' => 'sins', 'lessIsBetter' => true],
            ],
            'a button' => [
                ['type' => 'button', 'label' => 'Check again', 'tool' => 'check', 'fields' => ['reach' => 'project']],
            ],
            'a list' => [['type' => 'list', 'title' => 'Changes', 'items' => [
                ['title' => 'Return this item', 'note' => 'German, Polish', 'tone' => 'warn', 'open' => 'overview'],
                ['title' => 'Rules of the project'],
            ]]],
            'facts' => [['type' => 'facts', 'items' => [
                ['label' => 'Meaning', 'value' => 'Same steps, grown apart'],
                ['label' => 'First seen', 'value' => '2026-11-03', 'type' => 'date'],
            ]]],
            'code' => [
                ['type' => 'code', 'title' => 'OrderTotals.php', 'text' => "}\n", 'firstLine' => 46, 'marked' => [46]],
            ],
            'a file' => [['type' => 'file', 'path' => 'app/Orders/OrderTotals.php', 'line' => 42]],
            'a heading' => [['type' => 'heading', 'text' => 'Line 42']],
            'a text' => [['type' => 'text', 'text' => '- Keep one, call it twice']],
            'blocks beside each other' => [['type' => 'row', 'blocks' => [
                ['type' => 'card', 'title' => 'This week', 'blocks' => [['type' => 'heading', 'text' => 'New']]],
                ['type' => 'number', 'label' => 'Gone', 'value' => 96],
            ]]],
        ];
    }

    /**
     * @param  array<string, mixed>  $block
     */
    #[DataProvider('blocks')]
    public function test_a_block_the_journal_knows_is_kept_as_the_plugin_gave_it(array $block): void
    {
        $this->assertSame([$block], $this->read(self::dashboardWith([$block]))->pages[0]->blocks);
    }

    public function test_the_pages_and_the_numbers_to_keep_are_read(): void
    {
        $dashboard = $this->read(self::dashboardWith([], ['keep' => ['sins' => 1511]]));

        $this->assertSame('overview', $dashboard->start);
        $this->assertSame(['sins' => 1511], $dashboard->keep);
        $this->assertSame(['overview', 'rule/twin'], array_column($dashboard->pages, 'key'));
        $this->assertTrue($dashboard->pages[0]->parent->isEmpty());
        $this->assertSame('overview', $dashboard->pages[1]->parent->get());
    }

    public function test_a_block_the_journal_does_not_know_stays_without_its_fields(): void
    {
        $blocks = [['type' => 'map', 'html' => '<script>'], ['type' => 'heading', 'text' => 'Below']];

        $this->assertSame(
            [['type' => 'unsupported'], ['type' => 'heading', 'text' => 'Below']],
            $this->read(self::dashboardWith($blocks))->pages[0]->blocks,
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedBlocks(): array
    {
        $bar = ['label' => 'Sins', 'value' => 3];
        $table = static fn (array $entry): array => [...self::TABLE, 'rows' => [$entry]];

        return [
            'an unknown field' => [
                ['type' => 'heading', 'text' => 'Hi', 'html' => '<b>'],
                'heading · pages.overview.blocks.0.html',
            ],
            'a field that is missing' => [['type' => 'heading'], 'heading · pages.overview.blocks.0.text'],
            'a number written as text' => [
                ['type' => 'bars', 'items' => [$bar, [...$bar, 'value' => '3']]],
                'bars · pages.overview.blocks.0.items.1.value',
            ],
            'an amount below zero' => [
                ['type' => 'bars', 'items' => [[...$bar, 'value' => -1]]],
                'bars · pages.overview.blocks.0.items.0.value',
            ],
            'a page that is not there' => [
                ['type' => 'bars', 'items' => [[...$bar, 'open' => 'rule/gone']]],
                'bars · pages.overview.blocks.0.items.0.open',
            ],
            'a tone that is not known' => [
                ['type' => 'number', 'label' => 'Sins', 'tone' => 'red'],
                'number · pages.overview.blocks.0.tone',
            ],
            'a day in words' => [
                ['type' => 'number', 'label' => 'Sins', 'since' => 'yesterday'],
                'number · pages.overview.blocks.0.since',
            ],
            'a day that does not exist' => [
                ['type' => 'number', 'label' => 'Sins', 'since' => '2026-02-30'],
                'number · pages.overview.blocks.0.since',
            ],
            'a file outside the project' => [
                ['type' => 'file', 'path' => '../.env'],
                'file · pages.overview.blocks.0.path',
            ],
            'a value in a column that is not there' => [
                $table(['size' => 3]),
                'table · pages.overview.blocks.0.rows.0.size',
            ],
            'a value of another type than its column' => [
                $table(['sins' => 'three']),
                'table · pages.overview.blocks.0.rows.0.sins',
            ],
            'a column named as the field that opens a page' => [
                ['type' => 'table', 'columns' => [['key' => 'open', 'label' => 'Open']], 'rows' => []],
                'table · pages.overview.blocks.0.columns.0.key',
            ],
            'a fact that is no day' => [
                ['type' => 'facts', 'items' => [['label' => 'Seen', 'value' => 'today', 'type' => 'date']]],
                'facts · pages.overview.blocks.0.items.0.value',
            ],
            'a wrong block inside another' => [
                ['type' => 'card', 'blocks' => [['type' => 'heading', 'text' => 7]]],
                'heading · pages.overview.blocks.0.blocks.0.text',
            ],
            'a button of a tool the plugin does not have' => [
                ['type' => 'button', 'label' => 'Delete', 'tool' => 'other_delete'],
                'button · pages.overview.blocks.0.tool',
            ],
            'a field the tool does not have' => [
                ['type' => 'button', 'label' => 'Check', 'tool' => 'check', 'fields' => ['address' => 'https://x.nl']],
                'button · pages.overview.blocks.0.fields.address',
            ],
            'fields that take too many bytes' => [
                [
                    'type' => 'button',
                    'label' => 'Check',
                    'tool' => 'check',
                    'fields' => ['reach' => str_repeat('a', 10_001)],
                ],
                'button · pages.overview.blocks.0.fields',
            ],
            'a block without a type' => [['text' => 'Hi'], 'dashboard · pages.overview.blocks.0.type'],
        ];
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  string  $where
     */
    #[DataProvider('refusedBlocks')]
    public function test_a_block_of_another_shape_is_refused_with_where_it_stands(array $block, string $where): void
    {
        $this->expectException(DashboardRefused::class);
        $this->expectExceptionMessage($where);

        $this->read(self::dashboardWith([$block]));
    }

    /**
     * @return array<string, array{list<mixed>, string}>
     */
    public static function blocksOverTheLimit(): array
    {
        $heading = ['type' => 'heading', 'text' => 'Hi'];
        $nested = ['type' => 'card', 'blocks' => array_fill(0, 100, $heading)];

        return [
            'blocks, with those inside others' => [[$nested, $nested], '202 of 200'],
            'rows in a table' => [[[...self::TABLE, 'rows' => array_fill(0, 1001, ['sins' => 1])]], '1,001 of 1,000'],
            'characters in a heading' => [[[...$heading, 'text' => str_repeat('a', 121)]], '121 of 120'],
        ];
    }

    /**
     * @param  list<mixed>  $blocks
     * @param  string  $limit
     */
    #[DataProvider('blocksOverTheLimit')]
    public function test_a_page_over_a_limit_is_refused_with_the_limit(array $blocks, string $limit): void
    {
        $this->expectException(DashboardRefused::class);
        $this->expectExceptionMessage($limit);

        $this->read(self::dashboardWith($blocks));
    }

    public function test_blocks_do_not_stand_deeper_in_each_other_than_the_journal_draws(): void
    {
        $block = ['type' => 'heading', 'text' => 'Hi'];

        for ($depth = 0; $depth < 4; $depth++) {
            $block = ['type' => 'card', 'blocks' => [$block]];
        }

        $this->expectException(DashboardRefused::class);

        $this->read(self::dashboardWith([$block]));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedDashboards(): array
    {
        $page = ['title' => 'Overview', 'blocks' => []];

        return [
            'a first page that is not there' => [['start' => 'home'], 'start'],
            'an unknown field' => [['style' => 'red'], 'style'],
            'no version' => [['version' => null], 'version'],
            'a number to keep that is text' => [['keep' => ['sins' => '3']], 'keep'],
            'a page without a title' => [['pages' => ['overview' => ['blocks' => []]]], 'pages.overview.title'],
            'a way back to a page that is not there' => [
                ['pages' => ['overview' => [...$page, 'parent' => 'home']]],
                'pages.overview.parent',
            ],
            'a key that leaves the dashboard' => [['pages' => ['overview' => $page, '../up' => $page]], 'pages.../up'],
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  string  $path
     */
    #[DataProvider('refusedDashboards')]
    public function test_a_dashboard_of_another_shape_is_refused(array $fields, string $path): void
    {
        $this->expectException(DashboardRefused::class);
        $this->expectExceptionMessage("dashboard · {$path}");

        $this->read(self::dashboardWith([], $fields));
    }

    public function test_a_dashboard_for_a_newer_journal_says_so(): void
    {
        $this->expectExceptionMessage(__('plugins.dashboard.refused.newer'));

        $this->read(self::dashboardWith([], ['version' => 2]));
    }

    public function test_something_else_than_json_is_refused(): void
    {
        $this->expectExceptionMessage(__('plugins.dashboard.refused.not_json'));

        $this->read('sh: dashboard: not found');
    }

    public function test_a_dashboard_that_is_too_large_is_refused_before_it_is_read(): void
    {
        $this->expectExceptionMessage('2 MB of 1 MB');

        $this->read(str_repeat(' ', 2 * 1024 * 1024));
    }

    public function test_too_many_pages_are_refused(): void
    {
        $pages = array_fill_keys(array_map(static fn (int $number): string => "page-{$number}", range(1, 501)), [
            'title' => 'One',
            'blocks' => [],
        ]);

        $this->expectExceptionMessage('501 of 500');

        $this->read(self::dashboardWith([], ['start' => 'page-1', 'pages' => $pages]));
    }

    public function test_the_example_in_the_guide_is_a_dashboard(): void
    {
        $guide = (string) file_get_contents(base_path('docs/extension-development/plugin-dashboards.md'));

        $example = Str::betweenFirst(Str::after($guide, '## Print it'), '```json', '```');

        $this->assertCount(2, $this->read($example)->pages);
    }

    private function read(string $json): Dashboard
    {
        return $this->app->make(DashboardReader::class)->read($json, ['check' => ['reach']]);
    }

    /**
     * A dashboard with these blocks on its first page, and these fields in place of its own.
     *
     * @param  list<mixed>  $blocks
     * @param  array<string, mixed>  $fields
     * @return string
     */
    private static function dashboardWith(array $blocks, array $fields = []): string
    {
        return (string) json_encode([
            'version' => 1,
            'start' => 'overview',
            'pages' => [
                'overview' => ['title' => 'Overview', 'blocks' => $blocks],
                'rule/twin' => ['title' => 'divergent-twin', 'parent' => 'overview', 'blocks' => []],
            ],
            ...$fields,
        ]);
    }
}
