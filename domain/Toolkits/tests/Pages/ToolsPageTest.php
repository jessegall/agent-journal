<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Dialogs\ToolDialog;
use Domain\Toolkits\Http\Pages\ToolsPage;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolsPage::class)]
final class ToolsPageTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use UsesTestCatalogues;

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
            ->has('results.items', 37)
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

    public function test_the_form_of_a_new_tool_offers_the_steps_that_install_programs_and_no_names_that_are_taken(): void
    {
        $dialog = $this->assertDialog(route('toolkits.tools'), self::toolDialog(), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.tool.steps', fn ($steps): bool => collect($steps)->pluck('key')->sort()->values()->all() === [
                'python-runtime',
                'search-tools',
            ])
            ->where('dialog.tool.probe', ToolEditorData::PROBE));

        $this->assertSame(
            ['steps', 'stepPrograms', 'probe', 'saveHref', 'toolsHref', 'archive'],
            array_keys($dialog['tool']),
        );
    }

    public function test_a_tool_is_refused_while_it_is_filled_in_with_the_words_its_save_is_refused_with(): void
    {
        $review = $this->reviewOf('Search', [['name' => 'rg', 'program' => 'rg'], ['name' => 'find', 'program' => 'rg']]);

        $refused = $this->withExceptionHandling()->post(ToolEditorData::saveAddress(), [
            'name' => 'Search',
            'contents' => [],
            'tool' => ['step' => 'search-tools', 'commands' => ['rg' => 'rg'], 'arguments' => ['--version']],
        ]);

        $message = ToolkitRefused::programTaken('rg', 'rg')->getMessage();

        $refused->assertSessionHasErrors();

        $this->assertContains($message, $refused->getSession()->get('errors')->all());
        $this->assertSame([$message, null], array_column($review['commands'], 'problem'));
        $this->assertSame([true, false], [$review['hasErrors'], $review['isReady']]);
        $this->assertSame(__('toolkits.tool_review.fix'), $review['line']);
    }

    public function test_a_tool_that_is_filled_in_says_what_is_missing_first_and_then_what_it_gives(): void
    {
        $command = ['name' => 'find-text', 'program' => 'rg'];

        $this->assertSame(__('toolkits.tool_review.choose_step'), $this->reviewOf('Search', [], step: '')['line']);
        $this->assertSame(__('toolkits.tool_review.name_needed'), $this->reviewOf(' ', [$command])['line']);
        $this->assertSame(__('toolkits.tool_review.command_needed'), $this->reviewOf('Search', [])['line']);

        $twice = $this->reviewOf('RIPGREP', [$command, $command]);

        $this->assertSame(__('toolkits.tool_review.name_taken', ['name' => 'RIPGREP']), $twice['nameProblem']);
        $this->assertSame(
            [null, __('toolkits.tool_review.twice', ['name' => 'find-text'])],
            array_column($twice['commands'], 'problem'),
        );

        $ready = $this->reviewOf('Search', [$command]);

        $this->assertSame('draft-1', $ready['requested']);
        $this->assertSame(__('toolkits.tool_review.gives', ['commands' => 'find-text']), $ready['line']);
        $this->assertTrue($ready['isReady']);
    }

    public function test_a_new_tool_stays_on_the_page_of_its_form_names_itself_there_and_shows_in_the_list(): void
    {
        $this->from(route('toolkits.index'))->post(ToolEditorData::saveAddress(), [
            'name' => 'Python 3',
            'contents' => [],
            'tool' => [
                'step' => 'python-runtime',
                'commands' => ['py3' => 'python3'],
                'arguments' => ['--version'],
            ],
        ])
            ->assertRedirect(route('toolkits.index'))
            ->assertInertiaFlash('created', 'python-3@1')
            ->assertInertiaFlash('notice', __('toolkits.resource.created_notice', ['name' => 'Python 3']));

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

    /**
     * What the form shows of the tool while it is filled in.
     *
     * @param  string  $name
     * @param  list<array{name: string, program: string}>  $commands
     * @param  string  $step
     * @return array<string, mixed>
     */
    private function reviewOf(string $name, array $commands, string $step = 'search-tools'): array
    {
        $values = [
            'draft' => 'draft-1',
            'tool' => [
                'name' => $name,
                'step' => $step,
                'commands' => $commands,
                'arguments' => ['--version'],
            ],
        ];

        $dialog = $this->assertDialog(
            route('toolkits.tools'),
            self::toolDialog(),
            static fn (AssertableInertia $dialog) => $dialog->has('dialog.review'),
            $values,
            'review',
        );

        return $dialog['review'];
    }

    /**
     * The form of a new tool.
     */
    private static function toolDialog(): DialogReferenceData
    {
        return DialogReferenceData::to(ToolDialog::class);
    }
}
