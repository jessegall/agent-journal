<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginProjectPage;
use Domain\Plugins\Resources\ProjectPluginResource;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginProjectPage::class)]
final class PluginProjectPageTest extends PluginPageTestCase
{
    private const array SCANS = ['checker' => [
        'image' => 'ghcr.io/acme/line-counter@sha256:0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef',
        'command' => ['lines', 'scan', '{project}'],
    ]];

    private const array SCAN_PERMISSIONS = ['project.read', 'checks.run', 'checks.run-image'];

    public function test_a_project_the_plugin_was_never_on_for_can_only_switch_it_on(): void
    {
        $project = $this->projectWithCheckout();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->get(route('plugins.projects.show', [$release->pluginId, $project->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('plugins/Project')
                ->where('choice.isOn', false)
                ->where('choice.settings.href', null)
                ->where('choice.startHref', null)
                ->whereNot('choice.switchHref', null)
                ->etc());
    }

    public function test_a_project_linked_to_a_folder_is_switched_on_without_a_checkout(): void
    {
        $project = $this->projectInFolder();
        $fields = [...self::CHECKS, ...self::SCANS];
        $release = $this->approvedImport($this->owner, '1.0.0', self::SCAN_PERMISSIONS, $fields);
        $address = route('plugins.projects.show', [$release->pluginId, $project->id]);
        $switch = $this->get($address)->inertiaProps('choice.switchHref');

        $this->post($switch)->assertRedirect();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('choice.isOn', true)
            ->where('choice.access.checkouts', [[
                'id' => null,
                'label' => __('plugins.checkout.linked_folder'),
            ]])
            ->where('choice.access.checkoutId', null)
            ->whereNot('choice.startHref', null)
            ->etc());
    }

    public function test_a_release_without_an_image_offers_its_update_in_place_of_a_scan(): void
    {
        $project = $this->projectWithCheckout();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run']);

        $this->switchedOnFor($project, $release);

        $this->get(route('plugins.projects.show', [$release->pluginId, $project->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('choice.startHref', null)
                ->where('choice.updateHref', route('plugins.show', $release->pluginId))
                ->etc());
    }

    public function test_a_linked_project_with_a_checkout_goes_to_its_checkout_until_another_place_is_picked(): void
    {
        $project = $this->linkedProjectWithCheckout();
        $checkout = $project->workingCheckouts()->firstOrFail();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);
        $address = route('plugins.projects.show', [$release->pluginId, $project->id]);

        $this->post($this->get($address)->inertiaProps('choice.switchHref'))->assertRedirect();

        $page = $this->get($address);

        $page->assertInertia(fn (AssertableInertia $page) => $page
            ->has('choice.access.checkouts', 2)
            ->where('choice.access.checkoutId', $checkout->id)
            ->etc());

        $this->post($page->inertiaProps('choice.access.checkoutHref'), ['checkoutId' => ''])->assertRedirect();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('choice.access.checkoutId', null)
            ->etc());
    }

    public function test_it_shows_the_settings_with_their_defaults_the_last_checks_and_the_access(): void
    {
        $project = $this->projectWithCheckout();
        $fields = [...self::CHECKS, ...self::SCANS];
        $release = $this->approvedImport($this->owner, '1.0.0', self::SCAN_PERMISSIONS, $fields);
        $choice = $this->switchedOnFor($project, $release);
        $run = $this->checkRunOf($choice, ['state' => 'passed']);

        $this->get(route('plugins.projects.show', [$release->pluginId, $project->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('choice.isOn', true)
                ->where('choice.settings.fields.0.key', 'level')
                ->where('choice.settings.fields.0.value', 'low')
                ->where('choice.settings.fields.0.choices', ['low', 'high'])
                ->where('choice.settings.fields.1.value', false)
                ->where('choice.runs.0.href', route('plugins.checks.show', [$release->pluginId, $run->id]))
                ->has('choice.access.checkouts', 1)
                ->whereNot('choice.startHref', null)
                ->etc());
    }

    public function test_it_counts_the_files_each_folder_gives_and_takes_away_the_largest_first(): void
    {
        $choice = $this->choiceWithFolders(['app', 'old', 'web'], ['**/bin', '**/tests']);

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('choice.folders.filesCount', 3)
            ->where('choice.folders.isLooking', false)
            ->where('choice.folders.checked', [
                [
                    'pattern' => 'web',
                    'count' => 2,
                    'isGone' => false,
                ],
                [
                    'pattern' => 'app',
                    'count' => 1,
                    'isGone' => false,
                ],
                [
                    'pattern' => 'old',
                    'count' => null,
                    'isGone' => true,
                ],
            ])
            ->where('choice.folders.leftOut', [
                [
                    'pattern' => '**/tests',
                    'count' => 2,
                    'isGone' => false,
                ],
                [
                    'pattern' => '**/bin',
                    'count' => null,
                    'isGone' => false,
                ],
            ])
            ->etc());
    }

    public function test_it_says_nothing_of_numbers_before_the_plugin_read_the_project(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);
        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);

        $this->get($this->addressOf($choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('choice.folders', [
                'filesCount' => null,
                'isLooking' => false,
                'checked' => [],
                'leftOut' => [],
                'search' => null,
                'failure' => null,
            ])
            ->etc());
    }

    /**
     * @param  array<string, string>  $visit
     * @param  list<array{pattern: string, count: int, isListed: bool}>  $offers
     */
    #[DataProvider('typedWords')]
    public function test_it_offers_folders_by_what_is_typed(array $visit, array $offers): void
    {
        $address = $this->addressOf($this->choiceWithFolders(['app', 'web'], ['**/tests']));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page->missing('folderOffers')->etc());

        $this->get("{$address}?".http_build_query($visit))->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('folderOffers', fn (AssertableInertia $reload) => $reload->where('folderOffers', $offers)->etc())
            ->etc());
    }

    /**
     * @return iterable<string, array{array<string, string>, list<array{pattern: string, count: int, isListed: bool}>}>
     */
    public static function typedWords(): iterable
    {
        yield 'a name stands for every folder called that, then for each by itself' => [
            [
                'offers' => 'checked',
                'words' => 'Tes',
            ],
            [
                [
                    'pattern' => '**/tests',
                    'count' => 2,
                    'isListed' => false,
                ],
                [
                    'pattern' => 'app/tests',
                    'count' => 1,
                    'isListed' => false,
                ],
                [
                    'pattern' => 'web/tests',
                    'count' => 1,
                    'isListed' => false,
                ],
            ],
        ];

        yield 'a name that is listed for every place comes alone' => [
            [
                'offers' => 'left_out',
                'words' => 'tests',
            ],
            [[
                'pattern' => '**/tests',
                'count' => 2,
                'isListed' => true,
            ]],
        ];

        yield 'the shortest name comes first, also when a longer one holds more' => [
            [
                'offers' => 'checked',
                'words' => 'd',
            ],
            [
                [
                    'pattern' => 'docs',
                    'count' => 1,
                    'isListed' => false,
                ],
                [
                    'pattern' => 'database',
                    'count' => 3,
                    'isListed' => false,
                ],
            ],
        ];

        yield 'a pattern is offered as it is typed' => [
            [
                'offers' => 'left_out',
                'words' => '**/*.ts',
            ],
            [[
                'pattern' => '**/*.ts',
                'count' => 3,
                'isListed' => false,
            ]],
        ];

        yield 'a path is offered with the folders below it' => [
            [
                'offers' => 'left_out',
                'words' => 'app/',
            ],
            [
                [
                    'pattern' => 'app',
                    'count' => 2,
                    'isListed' => false,
                ],
                [
                    'pattern' => 'app/tests',
                    'count' => 1,
                    'isListed' => false,
                ],
            ],
        ];

        yield 'a half path gives the folders that start with it' => [
            [
                'offers' => 'left_out',
                'words' => 'App/te',
            ],
            [[
                'pattern' => 'app/tests',
                'count' => 1,
                'isListed' => false,
            ]],
        ];

        yield 'a dot is offered as the whole project' => [
            [
                'offers' => 'checked',
                'words' => '.',
            ],
            [
                [
                    'pattern' => '.',
                    'count' => 10,
                    'isListed' => false,
                ],
                [
                    'pattern' => '.config',
                    'count' => 1,
                    'isListed' => false,
                ],
            ],
        ];

        yield 'nothing typed gives what is not checked yet, the largest first and nothing hidden' => [
            [
                'offers' => 'checked',
                'words' => '',
            ],
            [
                [
                    'pattern' => 'database',
                    'count' => 3,
                    'isListed' => false,
                ],
                [
                    'pattern' => 'docs',
                    'count' => 1,
                    'isListed' => false,
                ],
            ],
        ];

        yield 'a name nothing has gives nothing' => [
            [
                'offers' => 'left_out',
                'words' => 'spec',
            ],
            [],
        ];
    }

    public function test_the_owner_of_the_project_reads_it_once_allowed_without_the_rest_of_the_plugin(): void
    {
        $manager = $this->newActor();

        $this->signIn($manager);

        $project = $this->projectWithCheckout();

        $this->signIn($this->owner);

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);

        $this->switchedOnFor($project, $release);

        $address = route('plugins.projects.show', [$release->pluginId, $project->id]);
        $allow = $this->get($address)->inertiaProps('choice.access.accessHref');

        $this->signIn($manager);
        $this->get($address)->assertNotFound();
        $this->post($allow, ['managersMayUpdate' => true]);
        $this->get($address)->assertNotFound();

        $this->signIn($this->owner);
        $this->post($allow, ['managersMayUpdate' => true])->assertRedirect();

        $this->signIn($manager);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('breadcrumbs', [])
            ->where('choice.access', null)
            ->where('choice.switchHref', null)
            ->where('choice.startHref', null)
            ->where('choice.runs', [])
            ->etc());
    }

    public function test_a_guessed_project_and_a_viewer_who_does_not_own_the_journal_find_nothing(): void
    {
        $project = $this->projectWithCheckout();
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->get("/plugins/{$release->pluginId}/projects/01jguessedaaaaaaaaaaaaaaaa")->assertNotFound();

        $this->assertHiddenFromOthers([route('plugins.projects.show', [$release->pluginId, $project->id])]);
    }

    /**
     * The plugin on for a project it read six files of, with both lists as the owner set them.
     *
     * @param  list<string>  $checked
     * @param  list<string>  $leftOut
     * @return ProjectPluginResource
     */
    private function choiceWithFolders(array $checked, array $leftOut): ProjectPluginResource
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read'], self::CHECKS);
        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);
        $settings = route('plugins.projects.settings', [$choice->pluginId, $choice->projectId]);

        $this->post($settings, [
            'seenRevision' => $choice->grantRevision,
            'checked' => $checked,
            'leftOut' => $leftOut,
        ])->assertSessionHasNoErrors();

        $this->readFiles($choice, [
            '.config/a.ts',
            'app/A.php',
            'app/tests/ATest.php',
            'database/Base.php',
            'database/seeds/A.php',
            'database/seeds/B.php',
            'docs/guide.md',
            'web/a.ts',
            'web/b.ts',
            'web/tests/a.ts',
        ]);

        return $choice;
    }

    /**
     * Where the plugin stands for its project.
     */
    private function addressOf(ProjectPluginResource $choice): string
    {
        return route('plugins.projects.show', [$choice->pluginId, $choice->projectId]);
    }
}
