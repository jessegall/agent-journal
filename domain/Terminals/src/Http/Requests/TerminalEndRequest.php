<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * A terminal that says its driver closed.
 */
#[Scoped]
final class TerminalEndRequest extends TerminalRequest
{
    /**
     * The processes the terminal confirmed it stopped before closing.
     *
     * @return list<string>
     */
    public function stoppedProcessIds(): array
    {
        $stopped = $this->string('stoppedProcesses')->toString();

        return array_values(array_filter(explode(',', $stopped), Str::isUlid(...)));
    }

    /**
     * The account whose sign-in the provider refused; empty when the run ended for another reason.
     */
    public function refusedAccountId(): string
    {
        return $this->string('refusedAccount')->toString();
    }

    /**
     * Whether the agent stopped as its provider has no room; an older launcher never says so.
     */
    public function hasNoRoom(): bool
    {
        return $this->boolean('noRoom');
    }

    /**
     * What the last turns of a run without a terminal report of its account; empty when the request holds none.
     */
    public function usageReport(): string
    {
        return $this->string('usage')->toString();
    }
}
