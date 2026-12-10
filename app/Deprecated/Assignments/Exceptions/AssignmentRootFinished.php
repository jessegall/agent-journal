<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Bus\Contracts\Refusals\RefusalRecovery;
use App\Deprecated\Processes\Data\RecoveryCall;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\Data\RecordIdentity;
use RuntimeException;

/**
 * @deprecated
 */
final class AssignmentRootFinished extends RuntimeException implements CodedRefusal, CommandRefusal, RefusalRecovery
{
    use RendersRefusal;

    private function __construct(string $message, private readonly RecoveryCall|null $recovery = null)
    {
        parent::__construct($message);
    }

    public static function for(RecordIdentity $root, RecoveryCall|null $recovery = null): self
    {
        return new self(
            sprintf(
                '%s %s is finished, so its work is not given out as a whole; assign single records instead.',
                $root->type,
                $root->id,
            ),
            $recovery,
        );
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }

    public function recovery(): RecoveryCall|null
    {
        return $this->recovery;
    }

    /**
     * @return array<string, mixed>
     */
    protected function details(): array
    {
        return RecoveryCall::detailsOf($this->recovery);
    }
}
