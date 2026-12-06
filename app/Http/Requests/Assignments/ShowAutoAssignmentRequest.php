<?php

declare(strict_types=1);

namespace App\Http\Requests\Assignments;

use App\Actors\Contracts\ActorTypes;
use App\Http\Requests\Assignments\Concerns\ReadsAutoAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which auto-assignment to show: one actor and one record type.
 */
#[Scoped]
final class ShowAutoAssignmentRequest extends FormRequest
{
    use ReadsAutoAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(ActorTypes $actorTypes): array
    {
        return [...$this->keyRules($actorTypes)];
    }
}
