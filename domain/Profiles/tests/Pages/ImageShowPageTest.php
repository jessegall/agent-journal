<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\DialogReferenceData;
use Domain\Profiles\Http\Pages\ImageShowPage;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Tests\Support\RefusingFileSource;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Inertia\Testing\AssertableInertia;
use Override;

#[PageTest(ImageShowPage::class)]
final class ImageShowPageTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    private ProfileResource $profile;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');

        $this->profile = $this->profile(['name' => 'Researcher']);
    }

    public function test_an_image_without_toolkits_is_only_the_base_and_ready(): void
    {
        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.name', 'Researcher')
            ->where('image.state.label', __('toolkits.states.ready'))
            ->has('image.blocks', 0)
            ->has('image.saves', 0)
            ->where('image.statusLine', null)
            ->missing('image.steps'));
    }

    public function test_a_ready_image_shows_its_toolkits_with_their_commands_and_its_saves(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);
        $this->saveKits($this->profile, 1, ['both-kit@1']);

        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.state.label', __('toolkits.states.ready'))
            ->has('image.blocks', 1)
            ->where('image.blocks.0.name', 'Both-Kit')
            ->where('image.blocks.0.commands.0.name', 'demo')
            ->where('image.blocks.0.commands.0.isLeftOut', false)
            ->missing('image.blocks.0.mark')
            ->where('image.saves.0.number', 2)
            ->where('image.saves.0.isInUse', true)
            ->where('image.saves.1.isInUse', false));
    }

    public function test_two_toolkits_with_the_same_tool_say_it_is_installed_once(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1', 'both-kit@1']);

        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.blocks.0.name', 'Demo-Kit')
            ->where('image.blocks.0.note', trans_choice('toolkits.blocks.shared', 1, [
                'commands' => 'demo',
                'name' => 'Both-Kit',
            ]))
            ->where('image.blocks.1.note', null));
    }

    public function test_an_image_that_waits_for_its_build_shows_the_first_step(): void
    {
        $this->holdBuilds();

        $this->saveKits($this->profile, 0, ['both-kit@1']);

        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.state.label', __('toolkits.states.queued'))
            ->where('image.statusLine', __('toolkits.image.installing', ['name' => 'Both-Kit']))
            ->where('image.steps.count', 3)
            ->where('image.steps.done', 0)
            ->where('image.steps.line', __('profiles.image.step', [
                'step' => 1,
                'count' => 3,
            ])));
    }

    public function test_a_command_that_did_not_pass_its_probe_is_shown_as_left_out(): void
    {
        $this->app->make(DockerService::class)->containerExitCodes = [0, 0, 127];

        $this->saveKits($this->profile, 0, ['both-kit@1']);

        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.state.label', __('toolkits.states.partial'))
            ->where('image.blocks.0.commands.1', [
                'name' => 'extra',
                'isLeftOut' => true,
                'isClashing' => false,
            ])
            ->where('image.blocks.0.mark.label', __('toolkits.blocks.left_out', ['commands' => 'extra']))
            ->where('image.repair.output', "extra\nexit 127")
            ->missing('image.repair.previousSave'));
    }

    public function test_a_toolkit_that_could_not_be_installed_is_named(): void
    {
        $this->app->instance(LockedFileSource::class, new RefusingFileSource(ReleaseFileRefused::digest('extra')));

        $this->assertThrows(fn () => $this->saveKits($this->profile, 0, ['both-kit@1']), ReleaseFileRefused::class);

        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.state.label', __('toolkits.states.failed'))
            ->where('image.statusLine', __('toolkits.image.not_installed', ['name' => 'Both-Kit']))
            ->where('image.blocks.0.mark.label', __('toolkits.blocks.not_installed'))
            ->missing('image.steps')
            ->where('image.repair.output', ReleaseFileRefused::digest('extra')->getMessage()));
    }

    public function test_a_build_that_fails_after_a_save_offers_the_save_before(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $this->app->make(DockerService::class)->exitCode = 1;

        $this->saveKits($this->profile, 1, ['both-kit@1']);

        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.state.label', __('toolkits.states.failed'))
            ->where('image.repair.previousSave', 1));
    }

    public function test_a_change_is_reviewed_on_its_reload_with_what_it_adds_and_takes_away(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $this->get($this->draftAddress(['both-kit@1']))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('draft')
            ->reloadOnly('draft', fn (AssertableInertia $reload) => $reload
                ->where('draft.chosen', ['both-kit@1'])
                ->where('draft.blocks.0.name', 'Both-Kit')
                ->where('draft.added', ['extra'])
                ->where('draft.removed', [])
                ->where('draft.problem', null)
                ->where('draft.preview', fn (string $preview): bool => $preview !== '')));

        $this->get($this->draftAddress([]))->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('draft', fn (AssertableInertia $reload) => $reload
                ->where('draft.blocks', [])
                ->where('draft.removed', ['demo'])));
    }

    public function test_the_image_takes_the_whole_page_with_every_toolkit_to_add_beside_it(): void
    {
        $this->get(
            route('profiles.images.show', $this->profile->id),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.isListHidden', true)
            ->missing('frame.phoneTabs')
            ->where(
                'addable.newToolkit.dialog.key',
                DialogReferenceData::to(ToolkitEditorData::class)->for(ToolkitEditorData::CREATE)->key,
            )
            ->where(
                'addable.items',
                static fn ($items): bool => collect($items)->pluck('block.key')->contains('demo-kit'),
            ));
    }

    public function test_two_toolkits_with_different_programs_under_one_name_cannot_be_saved(): void
    {
        $this->importCatalogue('same-command');

        $this->createEntry('my-kit', $this->kitValue(['demo@1']));
        $this->createEntry('other-kit', $this->kitValue(['other-demo@1']));

        $this->get($this->draftAddress([
            'my-kit@1',
            'other-kit@1',
        ]))->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('draft', fn (AssertableInertia $reload) => $reload
                ->where('draft.problem', trans_choice('toolkits.image.clash', 1, ['commands' => 'demo']))
                ->where('draft.preview', null)
                ->where('draft.blocks.0.isClashing', true)
                ->where('draft.blocks.0.note', __('toolkits.blocks.clash', [
                    'command' => 'demo',
                    'name' => 'Other-kit',
                ]))
                ->where('draft.blocks.0.commands.0.isClashing', true)));
    }

    public function test_delete_saves_the_image_with_no_toolkits_and_its_menu_opens_the_profile(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $actions = $this->get(
            route('profiles.images.show', $this->profile->id),
        )->inertiaProps('image.actions.menu.actions');

        $this->assertSame(route('profiles.show', $this->profile->id), $actions[0]['href']);
        $this->assertTrue($actions[1]['isDangerous']);

        $this->post($actions[1]['href'])->assertRedirect();

        $this->openImage(fn (AssertableInertia $page) => $page
            ->where('image.blocks', [])
            ->has('image.actions.menu.actions', 1));
    }

    public function test_a_hidden_profile_has_no_image_page(): void
    {
        $hidden = $this->domain(ProfilesApi::class)->createHidden(
            'toolkits.try',
            name: 'Hidden',
            program: new ClaudeAccountProvider(),
            model: 'haiku',
            brief: 'Try the image.',
        );

        $this->withExceptionHandling()->get(route('profiles.images.show', $hidden->id))->assertNotFound();
    }

    /**
     * The address of the image with toolkits that are not saved yet.
     *
     * @param  list<string>  $chosen
     * @return string
     */
    private function draftAddress(array $chosen): string
    {
        return route('profiles.images.show', [
            'profile' => $this->profile->id,
            'chosen' => $chosen,
        ]);
    }

    /**
     * Opens the page of the profile's image and checks what it sends.
     *
     * @param  callable(AssertableInertia): AssertableInertia  $probe
     */
    private function openImage(callable $probe): void
    {
        $this->get(route('profiles.images.show', $this->profile->id))->assertInertia($probe);
    }
}
