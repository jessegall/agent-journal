<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Commands\SaveCustomTool\SaveCustomToolCommand;
use Domain\Toolkits\Commands\TestCustomTool\TestCustomToolCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Http\Pages\ImageShowPage;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImageShowPage::class)]
final class ImageShowPageTest extends EngineTestCase
{
    use ProposesImageTools;
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    /**
     * The values of the kubectx tool as its form sends them.
     */
    private const array KUBECTX = [
        'name' => 'kubectx',
        'lines' => 'RUN apt-get install -y kubectx',
        'check' => 'kubectx --help',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_a_tool_proposed_for_the_image_is_decided_on_its_page(): void
    {
        $image = $this->createImage('Web tools');
        $proposal = $this->propose($this->agentActor(), $image);

        $this->get(route('toolkits.images.show', $image->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('imageProposals.items', 1)
            ->where('imageProposals.items.0.availability', __('toolkits.proposal.available'))
            ->where('imageProposals.items.0.downloadsLine', __('toolkits.proposal.downloads'))
            ->where('imageProposals.items.0.approve.href', ReaderActionAddress::of(
                ApproveImageProposalCommand::class,
                $proposal->id,
            )));
    }

    public function test_the_proposals_of_an_image_show_a_page_at_a_time(): void
    {
        $image = $this->createImage('Web tools');
        // One agent has at most five proposals waiting.
        $agents = [$this->agentActor(), $this->agentActor(), $this->agentActor()];

        foreach (range(1, 11) as $number) {
            $this->propose($agents[$number % 3], $image, name: "tool-{$number}");
        }

        $this->get(route('toolkits.images.show', $image->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('imageProposals.items', 10)
            ->where('imageProposals.moreHref', route('toolkits.images.show', [
                'image' => $image->id,
                'proposals' => 2,
            ]))
            ->etc());

        $this->get(route('toolkits.images.show', ['image' => $image->id, 'proposals' => 2]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('imageProposals.items', 11)
                ->where('imageProposals.moreHref', null)
                ->etc(),
        );
    }

    public function test_the_image_shows_beside_the_list_with_its_toolkits_and_the_catalogue_by_group(): void
    {
        $image = $this->createImage('Web tools', ['php-toolkit']);

        $this->get(route('toolkits.images.show', $image->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $image->id)
            ->where('detail.component.path', 'components/image/ImageEditor')
            ->where('results.items.0.label', 'Web tools')
            ->where('image.name', 'Web tools')
            ->where('image.state.label', __('toolkits.image_states.not_built'))
            ->where('image.facts', __('toolkits.images_page.not_built'))
            ->where('image.usedBy', [])
            ->where('image.toolkitKeys', ['php-toolkit'])
            ->where('image.changes', [__('toolkits.images_page.added', ['name' => 'PHP'])])
            ->where('image.builtKeys', [])
            ->where('image.canBuild', true)
            ->where('imageLinks.updateHref', ReaderActionAddress::of(UpdateToolkitImageCommand::class, $image->id))
            ->where('imageLinks.buildHref', ReaderActionAddress::of(BuildToolkitImageCommand::class, $image->id))
            ->where('imageLinks.saveToolHref', ReaderActionAddress::of(SaveCustomToolCommand::class, $image->id))
            ->where('imageLinks.testToolHref', ReaderActionAddress::of(TestCustomToolCommand::class, $image->id))
            ->where('image.failedTool', null)
            ->where('image.test', null)
            ->where('imageCatalogue', static function (Collection $groups): bool {
                $labels = $groups->pluck('label')->all();
                $php = collect($groups->first()['toolkits'])->firstWhere('key', 'php-toolkit');

                return $labels === [
                    __('toolkits.groups.languages'),
                    __('toolkits.groups.databases'),
                    __('toolkits.groups.cloud'),
                    __('toolkits.groups.build'),
                    __('toolkits.groups.containers'),
                ] && $php['commands'] === 'php  composer';
            })
            ->etc());
    }

    public function test_new_image_makes_an_image_and_opens_it(): void
    {
        $values = ['name' => __('toolkits.images_page.new_name')];

        $response = $this->post(ReaderActionAddress::withoutRecord(CreateToolkitImageCommand::class, $values));

        $image = ToolkitImage::query()->sole();

        $response->assertRedirect(route('toolkits.images.show', $image->id));
        $this->assertSame(__('toolkits.images_page.new_name'), $image->name);
    }

    public function test_a_change_posted_from_the_page_saves_the_toolkits_without_a_build(): void
    {
        $image = $this->createImage('Web tools');

        $this->post(ReaderActionAddress::of(UpdateToolkitImageCommand::class, $image->id), [
            'toolkits' => ['search', 'json-and-yaml'],
        ]);

        $this->assertSame(['search', 'json-and-yaml'], $this->storedImage($image)->toolkits);
        $this->assertTrue($this->storedImage($image)->build_digest->isEmpty());
    }

    public function test_saving_a_new_tool_stays_on_the_image_and_puts_the_tool_in_it(): void
    {
        $image = $this->createImage('Infra');
        $address = route('toolkits.images.show', $image->id);

        $this->from($address)
            ->post(ReaderActionAddress::of(SaveCustomToolCommand::class, $image->id), self::KUBECTX)
            ->assertRedirect($address);

        $this->assertSame(['kubectx-toolkit'], $this->storedImage($image)->toolkits);
    }

    public function test_a_test_of_a_tool_shows_with_where_its_build_stands(): void
    {
        $this->useBuildStandIns();

        $image = $this->createImage('Infra');

        $this->post(ReaderActionAddress::of(TestCustomToolCommand::class, $image->id), self::KUBECTX);

        $this->get(route('toolkits.images.show', $image->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('image.test.toolkit', 'kubectx-toolkit')
            ->where('image.test.state.label', __('toolkits.test_states.running'))
            ->where('image.test.isRunning', true)
            ->where('image.test.output', null)
            ->where('image.toolkitKeys', [])
            ->etc());
    }

    public function test_a_failed_build_offers_its_custom_tool_to_edit_and_retry_builds_the_edited_tool(): void
    {
        $this->useBuildStandIns();

        $image = $this->createImage('Infra');

        $this->post(ReaderActionAddress::of(SaveCustomToolCommand::class, $image->id), self::KUBECTX);

        $this->buildImage($image);

        $build = $this->buildsOfImage($image)->first();

        $this->claim($build, 'secret-1');

        $this->finish($build, 1, 'secret-1', true);

        $version = ['version' => $build->refresh()->version];
        $retry = ReaderActionAddress::of(RetryToolkitBuildCommand::class, $build->id, $version);

        $this->assertImagePage($image, fn (AssertableInertia $page) => $page
            ->where('image.failedTool', [
                ...self::KUBECTX,
                'toolkit' => 'kubectx-toolkit',
            ])
            ->where('image.retryHref', $retry));

        $edited = [
            ...self::KUBECTX,
            'lines' => 'RUN apt-get install -y kubectx-tools',
            'toolkit' => 'kubectx-toolkit',
        ];

        $this->post(ReaderActionAddress::of(SaveCustomToolCommand::class, $image->id), $edited);

        $this->assertImagePage($image, fn (AssertableInertia $page) => $page
            ->where('image.failedTool.lines', 'RUN apt-get install -y kubectx-tools')
            ->where('image.retryHref', ReaderActionAddress::of(BuildToolkitImageCommand::class, $image->id)));
    }

    /**
     * Puts the Docker stand-in in place, keeps builds queued and observes the targets of both drivers.
     */
    private function useBuildStandIns(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();

        $this->observeTarget('claude');
        $this->observeTarget('codex');
    }

    /**
     * Opens the image's page and checks what it shows.
     *
     * @param  ToolkitImageResource  $image
     * @param  callable(AssertableInertia): AssertableInertia  $shows
     */
    private function assertImagePage(ToolkitImageResource $image, callable $shows): void
    {
        $this->get(route('toolkits.images.show', $image->id))
            ->assertInertia(static fn (AssertableInertia $page) => $shows($page)->etc());
    }
}
