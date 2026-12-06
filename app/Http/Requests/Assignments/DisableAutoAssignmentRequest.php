<?php

declare(strict_types=1);

namespace App\Http\Requests\Assignments;

use App\Actors\Contracts\ActorTypes;
use App\Assignments\Commands\DisableAutoAssignment\DisableAutoAssignmentCommand;
use App\Http\Requests\Assignments\Concerns\ReadsAutoAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An auto-assignment to turn off, and the revision the caller read.
 */
#[Scoped]
final class DisableAutoAssignmentRequest extends FormRequest
{
    use ReadsAutoAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(ActorTypes $actorTypes): array
    {
        $keyRules = $this->keyRules($actorTypes);
        $revisionRules = $this->revisionRules();

        return [
            ...$keyRules,
            ...$revisionRules,
        ];
    }

    public function command(): DisableAutoAssignmentCommand
    {
        return new DisableAutoAssignmentCommand($this->key(), $this->expectedRevision());
    }
}
