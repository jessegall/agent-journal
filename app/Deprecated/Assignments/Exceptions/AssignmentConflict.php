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
final class AssignmentConflict extends RuntimeException implements CodedRefusal, CommandRefusal, RefusalRecovery
{
    use RendersRefusal;

    private function __construct(private readonly RecordIdentity $record, string $message)
    {
        parent::__construct($message);
    }

    public static function heldByAnother(RecordIdentity $record): self
    {
        return new self(
            $record,
            "{$record->type} {$record->id} is held by someone else; read its assignment and reassign it deliberately.",
        );
    }

    public static function staleReference(RecordIdentity $record): self
    {
        return new self(
            $record,
            "The assignment of {$record->type} {$record->id} changed since it was read; read it again.",
        );
    }

    protected function status(): int
    {
        return 409;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }

    public function recovery(): RecoveryCall
    {
        return new RecoveryCall('assignments_read', [
            'record_type' => $this->record->type,
            'record_id' => $this->record->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function details(): array
    {
        return RecoveryCall::detailsOf($this->recovery());
    }
}
