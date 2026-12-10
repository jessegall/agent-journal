<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Requests;

use App\Http\Requests\DataFormRequest;
use Domain\Problems\Dtos\ProblemChange;
use Illuminate\Container\Attributes\Scoped;

/**
 * One console action: a row action names the problem and the version the owner saw; Show all names none.
 *
 * @extends DataFormRequest<ProblemChange>
 *
 * @deprecated
 */
#[Scoped]
final class ChangeProblemRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ProblemChange::class;
    }
}
