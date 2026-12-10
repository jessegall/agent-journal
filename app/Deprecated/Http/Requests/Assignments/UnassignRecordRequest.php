<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Assignments;

use App\Deprecated\Actors\Contracts\ActorTypeRegistry;
use App\Deprecated\Http\Requests\Assignments\Concerns\ParsesAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which record to release and the assignment it is expected to have now.
 *
 * @deprecated
 */
#[Scoped]
final class UnassignRecordRequest extends FormRequest
{
    use ParsesAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(ActorTypeRegistry $actorTypes): array
    {
        $requestTypes = $actorTypes->requestTypes();
        $recordRules = $this->recordRules();
        $expectedRules = $this->expectedRules($requestTypes);

        return [
            ...$recordRules,
            ...$expectedRules,
        ];
    }
}
