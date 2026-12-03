<?php

declare(strict_types=1);

namespace App\Http\Requests\Problems;

use App\Http\Requests\DataFormRequest;
use App\Problems\Dtos\ProblemChange;

/**
 * One console action: a row action names the problem and the version the owner saw; Show all names none.
 *
 * @extends DataFormRequest<ProblemChange>
 */
final class ChangeProblemRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ProblemChange::class;
    }
}
