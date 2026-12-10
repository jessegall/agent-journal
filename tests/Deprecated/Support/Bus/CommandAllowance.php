<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use App\Deprecated\Bus\OutsideCommandAllowance;
use Closure;

final readonly class CommandAllowance
{
    public function __construct(private OutsideCommandAllowance $allowance) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function forbidDuring(Closure $work): mixed
    {
        $wasAllowed = $this->allowance->isAllowed();
        $this->allowance->forbid();

        try {
            return $work();
        } finally {
            if ($wasAllowed) {
                $this->allowance->allow();
            }
        }
    }
}
