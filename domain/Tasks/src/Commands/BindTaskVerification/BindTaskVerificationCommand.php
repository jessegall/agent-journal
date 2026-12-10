<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskVerification;

use Domain\Tasks\TaskCommand;

/**
 * Binds a published result receipt to the task check of its process run, once; run by the journal after the receipt
 * committed. A receipt of a process run no check names binds nothing.
 *
 * @extends TaskCommand<null>
 *
 * @deprecated
 */
final readonly class BindTaskVerificationCommand extends TaskCommand
{
    public function __construct(public string $runId, public string $receiptId) {}
}
