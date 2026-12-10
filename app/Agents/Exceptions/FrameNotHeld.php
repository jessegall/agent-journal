<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A lift of work the stack holds no live frame for: the work was never started there, or it is already over.
 *
 * @deprecated
 */
final class FrameNotHeld extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function for(AgentState $state, StackTarget $target): self
    {
        return new self(sprintf(
            'The stack of %s holds no live %s work to bring back on top; start the work first.',
            $target->description(),
            $state::class,
        ));
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }

    protected function status(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
