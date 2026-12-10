<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Whether a document or a report may be changed: every actor may change any record.
 */
final readonly class RecordChangeGuard
{
    public function assertChangeOf(Model $record): void {}

    public function canChange(Model $record): bool
    {
        return true;
    }
}
