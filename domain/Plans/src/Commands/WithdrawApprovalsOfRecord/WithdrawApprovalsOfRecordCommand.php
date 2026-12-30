<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\WithdrawApprovalsOfRecord;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Records\RecordReference;
use Domain\Plans\Commands\PlanCommand;

/**
 * Takes back every yes about a record that is gone.
 *
 * @extends PlanCommand<null>
 */
#[Atomic]
final readonly class WithdrawApprovalsOfRecordCommand extends PlanCommand
{
    public function __construct(public RecordReference $subject) {}
}
