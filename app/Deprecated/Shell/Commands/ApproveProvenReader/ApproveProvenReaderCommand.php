<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveProvenReader;

use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\ShellCommand;

/**
 * A proven reader of a command already allowed is approved by its proof, the journal approving it as itself; only the
 * job that follows a recorded proof runs it.
 *
 * @extends ShellCommand<ApprovalReceipt>
 *
 * @deprecated
 */
final readonly class ApproveProvenReaderCommand extends ShellCommand
{
    /**
     * The work the journal approves a proven reader under, as itself.
     */
    public const string APPROVAL_ENTRY = 'proven reader approval';

    public function __construct(
        public string $requestId,
        public string $readerRevisionId,
        public string $proofId,
        public OwnerApproval $approval,
    ) {}
}
