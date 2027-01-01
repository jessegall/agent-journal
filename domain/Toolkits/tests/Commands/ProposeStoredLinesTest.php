<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Toolkits\Catalogue\ToolkitManifestReader;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Commands\DeclineImageProposal\DeclineImageProposalCommand;
use Domain\Toolkits\Data\DeclineImageProposalData;
use Domain\Toolkits\Commands\ProposeStoredLines\ProposeStoredLinesCommand;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Support\UnapprovedLinesReader;
use Domain\Toolkits\Tests\Support\StoresAgentLines;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProposeStoredLinesCommand::class)]
final class ProposeStoredLinesTest extends EngineTestCase
{
    use StoresAgentLines;
    use UsesTestCatalogues;

    private Actor $agent;

    private ToolkitImageResource $image;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->importCatalogue('two-steps');

        $this->image = $this->createImage('Web tools');
        $this->agent = $this->agentActor();
        $this->storeLinesOfTheAgent($this->agent, $this->image);
    }

    public function test_lines_an_agent_stored_are_proposed_once_and_run_after_a_user_approves(): void
    {
        $this->assertCount(1, $this->unapproved());

        $step = ToolkitEntry::query()->withKeys(['rsync-install'])->sole();
        $command = new ProposeStoredLinesCommand($this->image->id, $step->key, $step->version);

        $proposed = $this->dispatch($command);

        $this->assertSame($proposed->id, $this->dispatch($command)->id);
        $this->assertSame($this->agent->actorId(), $proposed->actorId);
        $this->assertSame(self::LINES, $proposed->lines);

        $this->dispatch(new ApproveImageProposalCommand($proposed->id));

        $this->assertSame([], $this->unapproved());
        $this->assertSame($step->version, $step->refresh()->version);
    }

    public function test_declined_stored_lines_can_still_be_approved(): void
    {
        $step = ToolkitEntry::query()->withKeys(['rsync-install'])->sole();
        $proposed = $this->dispatch(new ProposeStoredLinesCommand($this->image->id, $step->key, $step->version));
        $this->dispatch(new DeclineImageProposalCommand($proposed->id, DeclineImageProposalData::new()));

        $this->dispatch(new ApproveImageProposalCommand($proposed->id));

        $this->assertSame([], $this->unapproved());
    }

    /**
     * The steps of the image that may not run.
     *
     * @return list<mixed>
     */
    private function unapproved(): array
    {
        $manifest = $this->app->make(ToolkitManifestReader::class)->manifestOf(['rsync-toolkit']);

        return $this->app->make(UnapprovedLinesReader::class)->read($manifest->entries);
    }
}
