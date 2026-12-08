<?php

declare(strict_types=1);

namespace App\Http\Requests\Assignments;

use App\Actors\Contracts\ActorTypeRegistry;
use App\Http\Requests\Assignments\Concerns\ReadsAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which record to move, the assignment it is expected to have now, and the new holder.
 */
#[Scoped]
final class ReassignRecordRequest extends FormRequest
{
    use ReadsAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(ActorTypeRegistry $actorTypes): array
    {
        $requestTypes = $actorTypes->requestTypes();
        $recordRules = $this->recordRules();
        $expectedRules = $this->expectedRules($requestTypes);
        $recipientRules = $this->recipientRules($requestTypes);

        return [
            ...$recordRules,
            ...$expectedRules,
            ...$recipientRules,
        ];
    }
}
