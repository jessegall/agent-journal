<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApproveAhead;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Support\ApproverReader;

#[Handles(ApproveAheadCommand::class)]
final readonly class ApproveAheadHandler extends CommandHandler
{
    public function __construct(private ApproverReader $approvers, private RecordTypeRegistry $records) {}

    /**
     * Keeps the yes of the user who asks, about a record that user sees.
     */
    public function handle(ApproveAheadCommand $command): AheadApproval
    {
        $user = $this->approvers->user();

        if ($this->records->findShownRecord($command->subject)->isEmpty()) {
            throw PlanRefused::approvalRecordMissing();
        }

        return AheadApproval::give($user, $command->subject);
    }
}
