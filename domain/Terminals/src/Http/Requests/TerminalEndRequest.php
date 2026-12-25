<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use Domain\Terminals\Enums\UpdateFailure;
use Illuminate\Container\Attributes\Scoped;

/**
 * A terminal that says its driver closed, or that it could not start again.
 */
#[Scoped]
final class TerminalEndRequest extends TerminalRequest
{
    /**
     * Why the terminal did not start again; none for one that only closed.
     *
     * @return Option<UpdateFailure>
     */
    public function restartFailure(): Option
    {
        return Option::fromValue($this->enum('restart', UpdateFailure::class));
    }
}
