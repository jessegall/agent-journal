<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Images;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\ImageAwaitsApproval;
use App\Engine\Options\Some;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Images\ToolkitImageSource;
use Domain\Toolkits\Images\VerifiedProgramReader;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\UnsealsBuilds;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitImageSource::class)]
final class ToolkitImageSourceTest extends EngineTestCase
{
    use ProposesImageTools;
    use RequestsToolkitBuilds;
    use UnsealsBuilds;
    use UsesTestCatalogues;

    private Actor $chooser;

    private ToolkitImageResource $image;

    /**
     * The image a conversation ran on, kept without a seal, with lines that wait for a yes.
     */
    private DriverImageData $saved;

    #[WritesRecords('Lines of agents were saved without a proposal before approval was asked.')]
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
        $this->importCatalogue('first');
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');

        $image = $this->createImage('Web tools');
        $this->image = $image;
        $this->dispatch(new ApproveImageProposalCommand($this->propose($this->agentActor(), $image)->id));
        $this->buildImage($image);

        $this->chooser = $this->newActor();
        $this->dispatch(new ChooseAgentImageCommand($image->id, $this->chooser->actorId()));

        ToolkitImageProposal::query()->delete();
        $this->unsealBuilds();

        $selection = $this->storedImage($image)->live_digest->get();
        $builds = ToolkitBuild::query()->forSelection($selection)->published()->get();
        $claude = $builds->firstOrFail(static fn (ToolkitBuild $build): bool => $build->target->provider === 'claude');
        $this->saved = $claude->publishedImage()->get();
    }

    public function test_a_saved_conversation_waits_for_the_yes_to_its_lines_and_a_new_start_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->source()->imageFor($this->chooser, $this->claude()),
            ToolkitRefused::class,
        );
        $this->assertThrows(
            fn () => $this->source()->imageFor($this->chooser, $this->claude(), new Some($this->saved)),
            ImageAwaitsApproval::class,
        );
        $this->assertThrows(
            fn () => $this->app->make(VerifiedProgramReader::class)->sealedImageOf($this->claude(), $this->saved),
            ImageAwaitsApproval::class,
        );
    }

    public function test_a_saved_conversation_goes_on_with_the_sealed_image_after_the_yes(): void
    {
        $this->assertThrows(
            fn () => $this->source()->imageFor($this->chooser, $this->claude(), new Some($this->saved)),
            ImageAwaitsApproval::class,
        );

        $this->dispatch(new ApproveImageProposalCommand(ToolkitImageProposal::query()->sole()->id));

        $image = $this->source()->imageFor($this->chooser, $this->claude(), new Some($this->saved))->get();

        $this->assertFalse($image->lacksSeal());
    }

    public function test_a_saved_conversation_goes_on_with_the_image_as_it_was_changed_since(): void
    {
        $this->changeToolkits($this->image, ['demo-kit']);
        $this->buildImage($this->image);

        $image = $this->source()->imageFor($this->chooser, $this->claude(), new Some($this->saved))->get();

        $this->assertNotSame($this->saved->selectionDigest->get(), $image->selectionDigest->get());
        $this->assertFalse($image->lacksSeal());
    }

    private function source(): ToolkitImageSource
    {
        return $this->app->make(ToolkitImageSource::class);
    }

    private function claude(): AccountProvider
    {
        return $this->app->make(AccountProviderRegistry::class)->of('claude');
    }
}
