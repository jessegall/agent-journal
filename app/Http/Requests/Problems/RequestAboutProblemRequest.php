<?php

declare(strict_types=1);

namespace App\Http\Requests\Problems;

use App\Http\Requests\DataFormRequest;
use App\Problems\Dtos\ProblemHandoff;

/**
 * A handoff: the problem and version the owner saw, an existing agent with the session it showed, and an optional
 * note.
 *
 * @extends DataFormRequest<ProblemHandoff>
 */
final class RequestAboutProblemRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ProblemHandoff::class;
    }
}
