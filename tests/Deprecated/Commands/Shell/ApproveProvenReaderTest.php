<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Shell\Commands\ApproveProvenReader\ApproveProvenReaderCommand;
use App\Deprecated\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Deprecated\Shell\Data\ReaderApproval;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Models\RuleProposal;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A proof of the request's own reader approves the request's proposal; a proof that is not of that reader is refused
 * and approves nothing.
 */
#[TestsCommand(ApproveProvenReaderCommand::class)]
final class ApproveProvenReaderTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    private string $reader;

    private string $proof;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: true);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);
        $this->reader = $this->reader();
        $this->proof = $this->journal->runAsStart(
            $this->start,
            new ProveReaderCommand($this->requestId, $this->reader, [$passed, $results]),
        )->get()->id;
    }

    public function test_the_proof_of_the_requests_reader_approves_its_proposal(): void
    {
        $this->journal->asSystem($this->approvalBy($this->proof), ApproveProvenReaderCommand::APPROVAL_ENTRY);

        $this->assertSame(ProposalStatus::Approved, RuleProposal::query()->sole()->status);
    }

    public function test_a_proof_of_no_reader_of_the_request_is_refused(): void
    {
        $this->expectException(RecordUnavailable::class);

        $this->journal->asSystem($this->approvalBy('no-such-proof'), ApproveProvenReaderCommand::APPROVAL_ENTRY);
    }

    private function approvalBy(string $proof): ApproveProvenReaderCommand
    {
        $approval = new OwnerApproval(1, 0, [new ReaderApproval($this->reader, $proof)], 'proven');

        return new ApproveProvenReaderCommand($this->requestId, $this->reader, $proof, $approval);
    }
}
