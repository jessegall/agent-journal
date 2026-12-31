<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use Domain\Terminals\Support\MachineMark;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A program of a user's machine asking which agents wait for it, with a linked folder's key for the user and the mark of
 * the machine.
 */
#[Scoped]
final class ListWaitingStartsRequest extends TerminalRequest
{
    /**
     * The digest of the machine's mark; not found without one.
     */
    public function machineDigest(): string
    {
        return MachineMark::in($this)->getOrThrow(new NotFoundHttpException());
    }
}
