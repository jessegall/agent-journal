<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Numbers;

use App\Deprecated\Records\Contracts\Numbered;
use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Models\Support\Numbers\LockingNumberAllocator;

/**
 * Hands a numbered record to the allocator as it is created, and never after.
 *
 * @deprecated
 */
final readonly class NumberObserver
{
    public function __construct(private LockingNumberAllocator $allocator) {}

    public function creating(Model&Numbered $record): void
    {
        $this->allocator->allocate($record);
    }
}
