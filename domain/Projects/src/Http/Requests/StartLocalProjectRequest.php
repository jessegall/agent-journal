<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\Concerns\HasNextStep;
use App\Http\Requests\Setup\SetupStepRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The start of the command way to connect a project: where the form goes on to, to show the command.
 */
#[Scoped]
final class StartLocalProjectRequest extends SetupStepRequest
{
    use HasNextStep;

    /**
     * The address to go on to is a path of the journal.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::nextStepRules();
    }
}
