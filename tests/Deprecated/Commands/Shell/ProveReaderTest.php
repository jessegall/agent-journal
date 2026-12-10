<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Exceptions\RevisionImmutable;
use App\Deprecated\Processes\Models\ReaderProof;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Deprecated\Shell\Commands\RecordEvidenceViews\RecordEvidenceViewsCommand;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Exceptions\ReaderProofFailed;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposal;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The journal proves a draft reader itself, by replaying it over real samples it captured for the request, one per
 * exit branch, after the request's actor read them.
 */
#[TestsCommand(ProveReaderCommand::class)]
final class ProveReaderTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    private const string UNRECOGNIZED_OUTPUT = 'output_unrecognized at stdout bytes 0-16';

    private const string NOT_READ = 'has not read';

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
    }

    public function test_a_reader_proven_on_a_passing_sample_alone_lists_the_other_branch_as_unproven(): void
    {
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: true);

        $refusal = $this->failedProof($this->reader(), [$passed]);

        $this->assertSame([1], $refusal->unprovenStatuses);
        $this->assertSame([], $refusal->failures);
        $this->assertSame(RequestStatus::AwaitingProof, $this->request()->status);
    }

    public function test_a_reader_that_leaves_an_error_line_unaccounted_fails_naming_its_offsets(): void
    {
        $passed = $this->sample(0, "error: disk full\n".self::PASSED_OUTPUT, isRead: true);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);

        $refusal = $this->failedProof($this->reader(), [$passed, $results]);

        $this->assertStringContainsString(self::UNRECOGNIZED_OUTPUT, implode(' ', $refusal->failures));
        $this->assertSame(0, ReaderProof::query()->count());
    }

    public function test_a_sample_its_author_never_read_proves_nothing(): void
    {
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: false);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);

        $refusal = $this->failedProof($this->reader(), [$passed, $results]);

        $this->assertStringContainsString(self::NOT_READ, implode(' ', $refusal->failures));
    }

    public function test_samples_for_every_branch_prove_the_reader_and_the_request_awaits_approval(): void
    {
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: true);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);
        $reader = $this->reader();

        $proofId = $this->journal->runAsStart(
            $this->start,
            new ProveReaderCommand($this->requestId, $reader, [$passed, $results]),
        )->get()->id;

        $proof = ReaderProof::query()->findOrFail($proofId);
        $this->assertSame([0, 1], array_map(fn ($branch) => $branch->status, $proof->proven_branches->items()));
        $this->assertArrayHasKey('stdout', $proof->proven_branches[0]->manifests);
        $this->assertSame(RequestStatus::AwaitingApproval, $this->request()->status);
        $this->assertTrue(ReaderRevision::query()->findOrFail($reader)->isProven());
        $proof->actor_id = 'someone-else';
        $this->assertThrows(fn () => $proof->save(), RevisionImmutable::class);
    }

    /**
     * A reader of a command the project already allows, proven on its agent's runs, is approved by its proof: the
     * agent never waits on the owner for how it reads its own output.
     */
    public function test_a_proven_reader_of_a_command_already_allowed_is_approved_at_once(): void
    {
        $this->approvePair();
        $this->requestId = $this->journal->actAsAgentIds($this->start->agent->id, $this->start->session->id)
            ->runUnkeyed(new OpenShellRequestCommand(
                operation: 'acme verify',
                bindingDigest: str_repeat('b', 64),
                line: 'acme verify',
                workingFolder: sys_get_temp_dir(),
                reason: RequestPauseReason::ReaderRequired,
                projectSelectionKey: ProjectSelection::all()->key(),
            ))->get()->id;
        $this->journal->runAsStart(
            $this->start,
            new ProposeShellRuleCommand($this->requestId, 'request-2', AcmeDeclaration::proposedVerify()),
        );
        $passed = $this->ownedReadRun(0, self::PASSED_OUTPUT);
        $results = $this->ownedReadRun(1, self::RESULTS_OUTPUT);

        $this->journal->runAsStart(
            $this->start,
            new ProveReaderCommand($this->requestId, $this->reader(), [$passed, $results]),
        );

        $this->assertSame(
            [2, ProposalStatus::Approved],
            [
                ClassificationRule::query()->sole()->active_revision,
                RuleProposal::query()->latest('id')->firstOrFail()->status,
            ],
        );
    }

    public function test_a_changed_reader_is_a_new_draft_without_a_proof(): void
    {
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: true);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);
        $this->journal->runAsStart(
            $this->start,
            new ProveReaderCommand($this->requestId, $this->reader(), [$passed, $results]),
        );

        $changed = ReaderRevision::query()->findOrFail($this->reader());

        $this->assertFalse($changed->isProven());
    }

    /**
     * @param  list<string>  $runs
     */
    /**
     * One of the agent's own ordinary runs of the command, ended and read by the agent, as it proves a reader with.
     */
    private function ownedReadRun(int $status, string $output): string
    {
        $piece = $this->normalRun($status, $output);
        $runId = $piece->process_run_id;
        $this->journal->runAsStart(
            $this->start,
            new RecordEvidenceViewsCommand($runId, [EvidenceRange::message($piece->id)], 0),
        );
        $this->journal->runAsStart(
            $this->start,
            new ReadOutputTailCommand($runId, segment: 1, stream: OutputStream::Stdout, lines: 50),
        );

        return $runId;
    }

    /**
     * @param  list<string>  $runs
     */
    private function failedProof(string $reader, array $runs): ReaderProofFailed
    {
        try {
            $this->journal->runAsStart(
                $this->start,
                new ProveReaderCommand($this->requestId, $reader, $runs),
            );
        } catch (ReaderProofFailed $refusal) {
            return $refusal;
        }

        $this->fail('The reader was proven.');
    }
}
