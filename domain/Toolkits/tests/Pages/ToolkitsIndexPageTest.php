<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\CheckToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Inertia\Testing\AssertableInertia;

#[PageTest(ToolkitsIndexPage::class)]
final class ToolkitsIndexPageTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;
    use VerifiesArchives;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_the_menu_offers_the_catalogue(): void
    {
        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigation.current.0', 'toolkits.index'));
    }

    public function test_the_shipped_kits_show_by_name_with_what_each_holds_and_how_many_entries_a_filter_has(): void
    {
        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', __('toolkits.title'))
            ->where('results.items', $this->hasLines([
                'JavaScript' => 'node, npm, npx',
                'Python' => 'python, python3, pip, pip3',
                'Search' => 'rg, fd',
                'Web basics' => 'curl, jq, git',
                'Web development' => 'curl, jq, git, node, npm, npx',
            ]))
            ->where('results.items.0.icon', Icon::Toolbox->value)
            ->where('filters.choices.0.count', 5)
            ->where('filters.choices.1.count', 10)
            ->where('filters.choices.2.count', 0)
            ->where('results.items', fn ($items): bool => collect($items)->pluck('usage', 'label')->all() === [
                'JavaScript' => __('toolkits.usage.base'),
                'Python' => trans_choice('toolkits.usage.images', 0),
                'Search' => trans_choice('toolkits.usage.images', 0),
                'Web basics' => __('toolkits.usage.base'),
                'Web development' => __('toolkits.usage.base'),
            ]));
    }

    public function test_a_search_finds_an_entry_by_its_name_or_key_in_any_case_and_keeps_the_filter(): void
    {
        $this->get(route('toolkits.index', ['search' => 'PYTHON']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Python'));

        $this->get(route('toolkits.index', ['search' => 'python-toolkit']))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));

        $this->get(route('toolkits.index', [
            'filter' => 'tools',
            'search' => 'python',
        ]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.line', 'python, python3')
            ->where('results.items.0.href', fn (string $href): bool => str_ends_with($href, '?filter=tools&search=python'))
            ->where('filters.listHref', route('toolkits.index').'?filter=tools&search=python'));
    }

    public function test_a_search_finds_a_toolkit_by_a_command_it_gives(): void
    {
        $this->get(route('toolkits.index', ['search' => 'npx']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', fn ($items): bool => collect($items)->pluck('label')->all() === [
                'JavaScript',
                'Web development',
            ]));
    }

    public function test_a_phone_shows_the_images_and_the_toolkits_as_two_tabs(): void
    {
        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.phoneTabs.beside', __('toolkits.images.title'))
            ->where('frame.phoneTabs.list', __('toolkits.title')));
    }

    public function test_the_dialog_of_a_new_toolkit_offers_everything_an_image_lacks_toolkits_first(): void
    {
        $this->get(route('toolkits.index', ['mode' => 'create']))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('editor')
            ->reloadOnly('editor', fn (AssertableInertia $reload) => $reload
                ->where('editor.name', '')
                ->where('editor.held', [])
                ->where('editor.picks', fn ($picks): bool => collect($picks)->pluck('name')->all() === [
                    'Python',
                    'Search',
                    'Python',
                    'fd',
                    'pip',
                    'ripgrep',
                ])));
    }

    public function test_a_toolkit_is_made_from_the_review_of_what_is_filled_in_and_opens_its_page(): void
    {
        $review = $this->reviewOf([
            'mode' => 'create',
            'named' => 'Data work',
            'picks' => [
                'rg@1',
                'python-toolkit@1',
            ],
        ]);

        $this->assertSame('data-work', $review['key']);
        $this->assertSame('', $review['problem']);

        $this->assertSame(['python', 'python3', 'pip', 'pip3', 'rg'], collect($review['commands'])->sortBy(
            static fn (string $command): int|false => array_search($command, [
                'python',
                'python3',
                'pip',
                'pip3',
                'rg',
            ], true),
        )->values()->all());

        $this->post(ReaderActionAddress::withoutRecord(CreateToolkitEntryCommand::class), [
            'name' => 'Data work',
            'contents' => [
                'rg@1',
                'python-toolkit@1',
            ],
            'preview' => $review['preview'],
        ])->assertRedirect(route('toolkits.show', $this->entryWithKey('data-work')->id));
    }

    public function test_the_review_says_what_stops_a_toolkit_and_gives_a_second_one_of_a_name_its_toolkit_key(): void
    {
        $this->assertSame('', $this->reviewOf(['mode' => 'create', 'named' => '', 'picks' => ['rg@1']])['preview']);
        $this->assertSame('', $this->reviewOf(['mode' => 'create', 'named' => 'Empty', 'picks' => []])['preview']);

        $this->assertSame('search-2', $this->reviewOf([
            'mode' => 'create',
            'named' => 'Search',
            'picks' => [
                'fd@1',
            ],
        ])['key']);
    }

    public function test_the_local_filter_shows_every_type_made_here_and_hides_what_shipped(): void
    {
        $this->seedSearchCopy();

        $items = collect($this->get(route('toolkits.index', ['filter' => 'local']))->inertiaProps('results.items'));

        $this->assertEqualsCanonicalizing(['yq', 'My tool', 'My-kit'], $items->pluck('label')->all());
        $this->assertSame('yq, rg, fd', $items->firstWhere('label', 'My-kit')['line']);
        $this->assertSame('yq', $items->firstWhere('label', 'yq')['line']);
        $this->assertSame(Icon::Terminal->value, $items->firstWhere('label', 'yq')['icon']);
    }

    public function test_a_card_shows_each_image_with_its_toolkits_its_state_and_the_way_to_it(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('claude');

        $profile = $this->profile(['name' => 'Researcher']);

        $this->profile(['name' => 'Reviewer']);

        $this->saveKits($profile, 0, ['python-toolkit@1', 'search@1']);

        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('overview.images', fn ($images): bool => collect($images)->pluck('toolkits', 'name')->all() === [
                'Reviewer' => [],
                'Researcher' => [
                    'Python',
                    'Search',
                ],
            ])
            ->where('overview.images.0.state.label', __('toolkits.states.ready'))
            ->where('overview.images.1.state.label', __('toolkits.states.queued'))
            ->where('overview.images.1.href', route('toolkits.images.show', $profile->id))
            ->where('results.items.1.usage', trans_choice('toolkits.usage.images', 1)));
    }

    /**
     * Makes a local kit of the shipped Search kit and the local tool yq, which a release archive named My tool brings
     * with its install step.
     */
    private function seedSearchCopy(): void
    {
        $this->seedTool('My tool', ['yq']);

        $this->createEntry('my-kit', $this->kitValue(['yq@1'], ['search@1']));
    }

    /**
     * Whether the items are exactly these names, each with its line.
     *
     * @param  array<string, string>  $lines
     * @return callable
     */
    private function hasLines(array $lines): callable
    {
        return static fn ($items): bool => collect($items)->pluck('line', 'label')->all() === $lines;
    }

    /**
     * The review the dialog reads for what is filled in.
     *
     * @param  array{mode: string, named: string, picks: list<string>}  $filled
     * @return array<string, mixed>
     */
    private function reviewOf(array $filled): array
    {
        $review = [];

        $this->get(route('toolkits.index', $filled))->assertInertia(
            static function (AssertableInertia $page) use (&$review): void {
                $page->reloadOnly('editorReview', static function (AssertableInertia $reload) use (&$review): void {
                    $review = $reload->toArray()['props']['editorReview'];
                });
            },
        );

        return $review;
    }

    public function test_the_archive_dialog_starts_blank_and_shows_the_viewers_verification_until_it_is_saved(): void
    {
        $data = $this->servedArchive($this->zipOf(['duckdb' => $this->program('linux/arm64')]));

        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.secondary.0.label', __('toolkits.actions.archive'))
            ->missing('archive.verification'));

        $this->post(ReaderActionAddress::withoutRecord(VerifyToolkitArchiveCommand::class), $data->toArray())->assertSessionHasNoErrors();

        $archive = ToolkitArchive::query()->sole();

        $this->get(route('toolkits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('archive.verification.status', ArchiveStatus::Checked->value)
            ->where('archive.verification.url', $data->url)
            ->where('archive.verification.line', __('toolkits.archive.checked', ['commands' => 'duckdb'])));

        $this->post(ReaderActionAddress::of(ImportToolkitArchiveCommand::class, $archive->id))
            ->assertInertiaFlash('notice', trans_choice('toolkits.archive.saved', 1));

        $this->get(route('toolkits.index', [
            'filter' => 'tools',
            'search' => 'duckdb',
        ]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->missing('archive.verification'));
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
}
