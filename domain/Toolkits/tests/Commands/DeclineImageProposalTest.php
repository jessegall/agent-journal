<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\DeclineImageProposal\DeclineImageProposalCommand;
use Domain\Toolkits\Data\DeclineImageProposalData;
use Domain\Toolkits\Enums\ImageProposalStatus;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeclineImageProposalCommand::class)]
final class DeclineImageProposalTest extends EngineTestCase
{
    use ProposesImageTools;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_a_declined_tool_is_saved_nowhere_and_keeps_why(): void
    {
        $image = $this->createImage('Web tools');
        $proposal = $this->propose($this->agentActor(), $image);
        $data = DeclineImageProposalData::new('Not on this image.');

        $this->dispatch(new DeclineImageProposalCommand($proposal->id, $data));

        $this->assertTrue($proposal->refresh()->status->is(ImageProposalStatus::Declined));
        $this->assertSame('Not on this image.', $proposal->answer->getOrElse(null));
        $this->assertSame([], $this->storedImage($image)->toolkits);
        $this->assertFalse(ToolkitEntry::query()->withKeys(['rsync-install'])->exists());
    }
}
