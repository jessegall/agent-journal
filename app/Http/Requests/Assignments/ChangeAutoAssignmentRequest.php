<?php

declare(strict_types=1);

namespace App\Http\Requests\Assignments;

use App\Actors\Contracts\ActorTypes;
use App\Assignments\Commands\ConfigureAutoAssignment\ConfigureAutoAssignmentCommand;
use App\Assignments\Commands\EnableAutoAssignment\EnableAutoAssignmentCommand;
use App\Http\Requests\Assignments\Concerns\ReadsAutoAssignmentInput;
use App\Support\AutoAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An auto-assignment to enable or configure: whose, for which record type, its candidates, size and the revision read.
 */
#[Scoped]
final class ChangeAutoAssignmentRequest extends FormRequest
{
    use ReadsAutoAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(ActorTypes $actorTypes): array
    {
        $keyRules = $this->keyRules($actorTypes);
        $candidatesRules = $this->candidatesRules();
        $revisionRules = $this->revisionRules();

        return [
            ...$keyRules,
            ...$candidatesRules,
            ...$revisionRules,
        ];
    }

    public function enableCommand(AutoAssignmentInput $input): EnableAutoAssignmentCommand
    {
        return new EnableAutoAssignmentCommand($input, $this->expectedRevision());
    }

    public function configureCommand(AutoAssignmentInput $input): ConfigureAutoAssignmentCommand
    {
        return new ConfigureAutoAssignmentCommand($input, $this->expectedRevision());
    }
}
