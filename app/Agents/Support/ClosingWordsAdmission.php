<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Bus\Results\AfterCommit;
use Closure;

/** Whether the agent may send its closing reply and the effect that follows a sent reply. */
final readonly class ClosingWordsAdmission
{
    /** @param (Closure(): AfterCommit)|null $onSent */
    public function __construct(public bool $isAllowed, private Closure|null $onSent = null) {}

    public function afterSending(): AfterCommit|null
    {
        return $this->onSent?->__invoke();
    }
}
