<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;
use Throwable;

/**
 * @deprecated
 */
final class AssigneeUnavailable extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<AssigneeUnavailable>
     */
    use ThrowsLater;

    public static function forActor(AssigneeIdentity $actor, Throwable|null $previous = null): self
    {
        return new self("The {$actor->type} {$actor->id} cannot receive work now.", 0, $previous);
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
