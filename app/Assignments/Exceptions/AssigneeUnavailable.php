<?php

declare(strict_types=1);

namespace App\Assignments\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Exceptions\Concerns\ThrowsLater;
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
