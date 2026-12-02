<?php

declare(strict_types=1);

namespace App\Records\Observers;

use App\Records\Contracts\Numbered;
use App\Records\Numbers\LockingNumberAllocator;
use Illuminate\Database\Eloquent\Model;

/**
 * Hands a numbered record to the allocator as it is created, and never after.
 */
final readonly class NumberObserver
{
    public function __construct(private LockingNumberAllocator $allocator) {}

    public function creating(Model&Numbered $record): void
    {
        $this->allocator->allocate($record);
    }
}
