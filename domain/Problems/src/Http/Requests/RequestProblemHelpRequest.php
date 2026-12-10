<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Requests;

use App\Http\Requests\DataFormRequest;
use Domain\Problems\Dtos\ProblemHandoff;
use Illuminate\Container\Attributes\Scoped;

/**
 * A handoff: the problem and version the owner saw, an existing agent with the session it showed, and an optional
 * note.
 *
 * @extends DataFormRequest<ProblemHandoff>
 *
 * @deprecated
 */
#[Scoped]
final class RequestProblemHelpRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ProblemHandoff::class;
    }
}
