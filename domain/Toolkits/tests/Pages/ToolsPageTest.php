<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Http\Dialogs\ToolDialog;
use Domain\Toolkits\Http\Pages\ToolsPage;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ToolsPage::class)]
final class ToolsPageTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_each_tool_shows_the_install_step_it_comes_from_and_how_many_toolkits_hold_it(): void
    {
        $ripgrepLine = __('toolkits.list.tool_line', [
            'step' => 'Search tools',
            'commands' => 'rg',
        ]);

        $pythonLine = __('toolkits.list.tool_line', [
            'step' => 'Python runtime',
            'commands' => 'python, python3',
        ]);

        $this->get(route('toolkits.tools'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('breadcrumbs.0.href', route('toolkits.index'))
            ->has('results.items', 32)
            ->where('results.items', fn ($items): bool => collect($items)->pluck('line', 'label')->only([
                'ripgrep',
                'Python',
            ])->all() === [
                'Python' => $pythonLine,
                'ripgrep' => $ripgrepLine,
            ])
            ->where('results.items', fn ($items): bool => collect($items)->pluck('usage', 'label')->only([
                'ripgrep',
                'curl',
            ])->all() === [
                'curl' => trans_choice('toolkits.usage.toolkits', 2),
                'ripgrep' => trans_choice('toolkits.usage.toolkits', 1),
            ])
            ->where('frame.actions.primary.label', __('toolkits.actions.new_tool'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(ToolDialog::class)->key));
    }

    public function test_the_newest_revisions_of_all_entries_come_in_one_query(): void
    {
        DB::enableQueryLog();

        $this->get(route('toolkits.tools'))->assertOk();

        $reads = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            static fn (string $query): bool => str_contains($query, 'as "number_aggregate"'),
        );

        $this->assertCount(1, $reads);
    }

    public function test_the_form_of_a_new_tool_offers_the_steps_that_install_programs_and_what_is_taken(): void
    {
        $this->assertDialog(route('toolkits.tools'), DialogReferenceData::to(ToolDialog::class), fn (
            AssertableInertia $dialog,
        ) => $dialog
            ->where('dialog.steps', fn ($steps): bool => collect($steps)->pluck('key')->sort()->values()->all() === [
                'python-runtime',
                'search-tools',
            ])
            ->where('dialog.commandOwners.rg', 'ripgrep')
            ->where('dialog.probe', ToolEditorData::PROBE)
            ->where('dialog.baseCommands', fn ($commands): bool => collect($commands)->contains('git')));
    }

    public function test_a_new_tool_made_from_its_form_shows_in_the_list(): void
    {
        $this->post(ToolEditorData::saveAddress(), [
            'name' => 'Python 3',
            'contents' => [],
            'tool' => [
                'step' => 'python-runtime',
                'commands' => ['py3' => 'python3'],
                'arguments' => ['--version'],
            ],
        ])->assertInertiaFlash('notice', __('toolkits.resource.created_notice', ['name' => 'Python 3']));

        $line = __('toolkits.list.tool_line', [
            'step' => 'Python runtime',
            'commands' => 'py3',
        ]);

        $this->get(
            route('toolkits.tools', ['search' => 'Python 3']),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.line', $line)
            ->where('results.items.0.usage', trans_choice('toolkits.usage.toolkits', 0)));
    }
}
