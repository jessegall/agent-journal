<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\VerifyToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Http\Dialogs\ArchiveDialog;
use Domain\Toolkits\Http\Dialogs\CreateToolkitDialog;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitsIndexPage::class)]
final class ToolkitsIndexPageTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsToolkitEntries;
    use UsesTestCatalogues;
    use VerifiesArchives;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    #[TestWith(['toolkits.index'])]
    #[TestWith(['toolkits.tools'])]
    #[TestWith(['toolkits.images.index'])]
    public function test_the_menu_marks_the_catalogue_on_each_of_its_tabs(string $tab): void
    {
        $this->get(route($tab))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigationCurrent.0', 'toolkits.images.index'));
    }

    public function test_the_shipped_kits_show_by_name_with_what_each_holds_and_the_tabs_count_what_they_hold(): void
    {
        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', __('toolkits.title'))
            ->has('results.items', 25)
            ->where('results.items', $this->hasLines([
                'Python' => 'python, python3, pip, pip3',
                'Search' => 'rg, fd',
                'Web basics' => __('toolkits.list.base_line', ['commands' => 'curl, jq, git']),
            ]))
            ->where('results.items.0.icon', Icon::Toolbox->value)
            ->where('results.items', static function (Collection $items): bool {
                $search = $items->firstWhere('label', 'Search');

                return $search['commands'] === ['rg', 'fd']
                    && $search['summary'] === trans_choice('toolkits.list.summary', 2);
            })
            ->where('frame.menu.groups', static function (Collection $groups): bool {
                $views = $groups->firstWhere('key', 'views')['items'];

                return array_column($views, 'label') === [__('toolkits.views.images'), __('toolkits.views.tools')];
            })
            ->where('frame.actions.primary.label', __('toolkits.actions.create'))
            ->has('landing.ways', 3)
            ->has('filters.choices', 0)
            ->where('results.items', fn ($items): bool => collect($items)->pluck('usage')->unique()->all() === [
                trans_choice('toolkits.usage.images', 0),
            ]));
    }

    public function test_a_search_finds_a_toolkit_by_its_name_or_key_in_any_case(): void
    {
        $this->get(route('toolkits.index', ['search' => 'PYTHON']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Python')
            ->where('results.items.0.href', route('toolkits.show', [
                $this->entryWithKey('python-toolkit')->id,
                'search' => 'PYTHON',
            ])));

        $this->get(
            route('toolkits.index', ['search' => 'python-toolkit']),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));
    }

    public function test_a_search_finds_a_toolkit_by_a_command_it_gives(): void
    {
        $this->get(route('toolkits.index', ['search' => 'npx']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', fn ($items): bool => collect($items)->pluck('label')->all() === [
                'Node',
                'Web development',
            ]));
    }

    public function test_the_dialog_of_a_new_toolkit_offers_everything_an_image_lacks_toolkits_first(): void
    {
        $this->assertDialog(route('toolkits.index'), DialogReferenceData::to(
            CreateToolkitDialog::class,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.editor.name', null)
            ->where('dialog.editor.held', [])
            ->where('dialog.editor.picks', fn ($picks): bool => self::toolkitsComeFirst(
                collect($picks)->pluck('type')->all(),
            )

                    && collect($picks)->pluck('name')->intersect(['Search', 'Python', 'fd', 'pip', 'ripgrep'])->count() === 6));
    }

    public function test_a_toolkit_is_made_from_the_review_of_what_is_filled_in_and_opens_its_page(): void
    {
        $review = $this->reviewOf([
            'named' => 'Data work',
            'picks' => ['rg@1', 'python-toolkit@1'],
        ]);

        $this->assertSame('data-work', $review['key']);
        $this->assertNull($review['problem']);

        $actual = collect($review['commands'])->sortBy(
            static fn (string $command): int|false => array_search($command, [
                'python',
                'python3',
                'pip',
                'pip3',
                'rg',
            ], true),
        )->values()->all();

        $this->assertSame(['python', 'python3', 'pip', 'pip3', 'rg'], $actual);

        $this->post(ReaderActionAddress::withoutRecord(CreateToolkitEntryCommand::class), [
            'name' => 'Data work',
            'contents' => ['rg@1', 'python-toolkit@1'],
            'preview' => $review['preview'],
        ])->assertRedirect(route('toolkits.show', $this->entryWithKey('data-work')->id));
    }

    public function test_the_review_says_what_stops_a_toolkit_and_gives_a_second_one_of_a_name_its_toolkit_key(): void
    {
        $this->assertNull($this->reviewOf([
            'named' => '',
            'picks' => ['rg@1'],
        ])['preview']);

        $this->assertNull($this->reviewOf([
            'named' => 'Empty',
            'picks' => [],
        ])['preview']);

        $this->assertSame('search-2', $this->reviewOf([
            'named' => 'Search',
            'picks' => ['fd@1'],
        ])['key']);
    }

    public function test_a_toolkit_made_here_says_custom_in_its_line_and_summary(): void
    {
        $this->seedSearchCopy();

        $items = collect($this->get(route('toolkits.index', ['search' => 'my-kit']))->inertiaProps('results.items'));

        $this->assertSame(['My-kit'], $items->pluck('label')->all());
        $this->assertSame(__('toolkits.list.custom_line', ['commands' => 'zq, rg, fd']), $items->first()['line']);
        $this->assertSame(trans_choice('toolkits.list.custom_summary', 3), $items->first()['summary']);
    }

    /**
     * Makes a local kit of the shipped Search kit and the local tool zq, which a release archive named My tool brings
     * with its install step.
     */
    private function seedSearchCopy(): void
    {
        $this->seedTool('My tool', ['zq']);

        $this->createEntry('my-kit', $this->kitValue(['zq@1'], ['search@1']));
    }

    /**
     * Whether the items hold these names, each with its line.
     *
     * @param  array<string, string>  $lines
     * @return callable
     */
    private function hasLines(array $lines): callable
    {
        $labels = array_keys($lines);

        return static fn ($items): bool => collect($items)->pluck('line', 'label')->only($labels)->all() === $lines;
    }

    /**
     * The review the dialog reads for what is filled in.
     *
     * @param  array{named: string, picks: list<string>}  $filled
     * @return array<string, mixed>
     */
    private function reviewOf(array $filled): array
    {
        $review = [];

        $this->assertDialog(
            route('toolkits.index'),
            DialogReferenceData::to(CreateToolkitDialog::class),
            static function (AssertableInertia $dialog) use (&$review): void {
                $review = $dialog->toArray()['props']['dialog']['review'];
            },
            $filled,
            'review',
        );

        return $review;
    }

    public function test_the_archive_dialog_starts_blank_and_shows_the_viewers_verification_until_it_is_saved(): void
    {
        $data = $this->servedArchive($this->zipArchiveOf(['duckdb' => $this->program('linux/arm64')]));

        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.secondary.1.label', __('toolkits.actions.archive'))
            ->missing('dialog'));

        $this->post(
            ReaderActionAddress::withoutRecord(VerifyToolkitArchiveCommand::class),
            $data->toArray(),
        )->assertSessionHasNoErrors();

        $archive = ToolkitArchive::query()->sole();

        $this->assertDialog(route('toolkits.index'), DialogReferenceData::to(ArchiveDialog::class), fn (
            AssertableInertia $dialog,
        ) => $dialog
            ->where('dialog.archive.verification.archive.status', ArchiveStatus::Checked->value)
            ->where('dialog.archive.verification.archive.url', $data->url)
            ->where('dialog.archive.verification.line', __('toolkits.archive.checked', ['commands' => 'duckdb'])));

        $this->post(ReaderActionAddress::of(ImportToolkitArchiveCommand::class, $archive->id))
            ->assertInertiaFlash('notice', trans_choice('toolkits.archive.saved', 1));

        $this->get(route('toolkits.tools', ['search' => 'duckdb']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));

        $this->assertDialog(route('toolkits.tools'), DialogReferenceData::to(ArchiveDialog::class), fn (
            AssertableInertia $dialog,
        ) => $dialog
            ->missing('dialog.archive.verification'));
    }

    public function test_the_archive_dialog_says_at_each_field_what_is_wrong_with_it(): void
    {
        $values = [
            'name' => 'DuckDB',
            'url' => 'no link',
            'sha256' => 'short',
            'platform' => 'linux/arm64',
            'programs' => [
                [
                    'member' => 'duckdb',
                    'command' => 'Two Words',
                    'arguments' => '',
                ],
            ],
        ];

        $this->withExceptionHandling()
            ->post(ReaderActionAddress::withoutRecord(VerifyToolkitArchiveCommand::class), $values)
            ->assertSessionHasErrors(['url', 'sha256', 'programs.0.command']);
    }

    /**
     * Whether no toolkit stands after a tool in the types, in their order.
     *
     * @param  list<string>  $types
     * @return bool
     */
    private static function toolkitsComeFirst(array $types): bool
    {
        $firstTool = array_search(__('toolkits.types.tool'), $types, true);

        return $firstTool === false || ! in_array(__('toolkits.types.toolkit'), array_slice($types, $firstTool), true);
    }
}
