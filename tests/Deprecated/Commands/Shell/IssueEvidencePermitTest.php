<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\IssueEvidencePermit\IssueEvidencePermitCommand;
use App\Deprecated\Shell\Exceptions\EvidencePermitRefused;
use App\Deprecated\Shell\Models\EvidencePermit;
use Tests\Fixtures\Agents\TestStart;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner issues an evidence permit for a known line, made out to its runner; an unknown line gets no permit.
 */
#[TestsCommand(IssueEvidencePermitCommand::class)]
final class IssueEvidencePermitTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        ProcessOutputDisk::fake();
        config(['journal.processes.runner' => true]);
        $this->start = $this->journal->signedStart('Test agent');
        $this->folder = sys_get_temp_dir().'/evidence-'.bin2hex(random_bytes(4));
        mkdir($this->folder.'/project', recursive: true);
        touch($this->folder.'/project/notes.txt');
    }

    public function test_a_known_line_gets_a_permit_for_its_runner(): void
    {
        $sourceLine = 'ls project';
        $agent = $this->agent();

        $permitId = $this->issue($sourceLine);

        $permit = EvidencePermit::query()->findOrFail($permitId);
        $this->assertSame(
            [$sourceLine, $agent->type, $agent->id],
            [$permit->source_line, $permit->runner_type, $permit->runner_id],
        );
    }

    public function test_an_unknown_line_gets_no_permit(): void
    {
        $this->assertThrows(fn () => $this->issue('python3 tool.py'), EvidencePermitRefused::class);
        $this->assertSame(0, EvidencePermit::query()->count());
    }

    private function issue(string $line): string
    {
        $agent = $this->agent();
        $this->journal->owner();

        return $this->journal->run(new IssueEvidencePermitCommand($line, $this->folder, $agent, projectSelectionKey: ProjectSelection::all()->key()))->get()->id;
    }

    private function agent(): ActorReference
    {
        return ActorReference::ofClass(Agent::class, $this->start->agent->id);
    }
}
