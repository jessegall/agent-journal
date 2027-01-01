<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Enums\ImageProposalStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\ProposalDraftReader;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApproveImageProposalCommand::class)]
final class ApproveImageProposalTest extends EngineTestCase
{
    use ProposesImageTools;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->importCatalogue('two-steps');
    }

    public function test_an_approved_tool_is_saved_as_the_agents_own_and_put_in_the_image(): void
    {
        $image = $this->createImage('Web tools', ['demo-kit']);
        $agent = $this->agentActor();
        $proposal = $this->propose($agent, $image);

        $this->dispatch(new ApproveImageProposalCommand($proposal->id));

        $this->assertTrue($proposal->refresh()->status->is(ImageProposalStatus::Approved));
        $this->assertSame(['demo-kit', 'rsync-toolkit'], $this->storedImage($image)->toolkits);

        $step = ToolkitEntry::query()->withKeys(['rsync-install'])->sole();

        $this->assertSame(self::LINES, $step->frozen()->stepLines());
        $this->assertSame($agent->actorId(), $step->ownerActorId()->getOrThrow(ToolkitRefused::notCustomTool()));
    }

    public function test_a_change_of_a_shared_toolkit_counts_only_for_the_images_it_was_proposed_with(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();
        $this->dispatch(new ApproveImageProposalCommand($this->propose($agent, $image)->id));
        $this->createImage('Scratch', ['rsync-toolkit']);

        $lines = 'RUN apt-get install -y rsync less';
        $change = $this->propose($agent, $image, $lines, toolkit: 'rsync-toolkit');
        $names = $this->app->make(ProposalDraftReader::class)->imageNamesOf($change->asResource());

        $this->assertSame(['Scratch', 'Web tools'], $names);

        $this->createImage('Later', ['rsync-toolkit']);

        $this->assertThrows(
            fn () => $this->dispatch(new ApproveImageProposalCommand($change->id)),
            ToolkitRefused::class,
        );
        $this->assertTrue($change->refresh()->isWaiting());
    }

    public function test_an_agent_cannot_approve(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();
        $proposal = $this->propose($agent, $image);

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch(new ApproveImageProposalCommand($proposal->id))),
            ToolkitRefused::class,
        );
        $this->assertTrue($proposal->refresh()->isWaiting());
        $this->assertSame([], $this->storedImage($image)->toolkits);
    }

    public function test_a_replaced_or_outdated_proposal_cannot_be_approved(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();
        $replaced = $this->propose($agent, $image);
        $waiting = $this->propose($agent, $image, 'RUN apt-get install -y rsync less');

        $this->changeToolkits($image, ['demo-kit']);

        foreach ([$replaced, $waiting] as $proposal) {
            $this->assertThrows(
                fn () => $this->dispatch(new ApproveImageProposalCommand($proposal->id)),
                ToolkitRefused::class,
            );
        }

        $this->assertSame(['demo-kit'], $this->storedImage($image)->toolkits);
    }
}
