<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Http\Middleware\LinkedFolderThrottleMiddleware;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * A request of the journal command in a linked folder, carrying the folder's key as its bearer value.
 */
#[Scoped]
class TerminalRequest extends FormRequest
{
    /**
     * The project whose linked folder holds the key; refused when no linked folder holds it.
     */
    public function project(): ProjectContract
    {
        return LinkedFolderThrottleMiddleware::projectOf($this)->getOrThrow(new UnauthorizedHttpException('Bearer'));
    }

    /**
     * The id of the actor the request acts as: the user who linked the folder.
     */
    public function ownerId(): string
    {
        return $this->project()->keyUser();
    }
}
