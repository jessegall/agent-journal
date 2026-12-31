<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Http\Requests\HookRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class TerminalProcessesRequest extends HookRequest
{
    /**
     * What a run without a terminal reports of its account; empty when the request holds none.
     */
    public function usageReport(): string
    {
        return $this->string('usage')->toString();
    }
}
