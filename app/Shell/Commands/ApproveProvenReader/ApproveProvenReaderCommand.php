<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveProvenReader;

use App\Bus\Attributes\HandledBy;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\ShellCommand;

/**
 * A proven reader of a command already allowed is approved by its proof, the journal approving it as itself; only the
 * proof that was just recorded runs it.
 *
 * @extends ShellCommand<ApprovalReceipt>
 */
#[HandledBy(ApproveProvenReaderHandler::class)]
final readonly class ApproveProvenReaderCommand extends ShellCommand
{
    /**
     * The trusted entry the journal approves a proven reader under, as itself.
     */
    public const string APPROVAL_ENTRY = 'proven reader approval';

    public function __construct(
        public string $requestId,
        public string $readerRevisionId,
        public string $proofId,
        public OwnerApproval $approval,
    ) {}
}
