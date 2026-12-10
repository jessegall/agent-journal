<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Assignments;

use App\Deprecated\Actors\Contracts\ActorTypeRegistry;
use App\Deprecated\Http\Requests\Assignments\Concerns\ParsesAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which record to give to whom; a record already held by another is refused by the writer.
 *
 * @deprecated
 */
#[Scoped]
final class AssignRecordRequest extends FormRequest
{
    use ParsesAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(ActorTypeRegistry $actorTypes): array
    {
        $requestTypes = $actorTypes->requestTypes();
        $recordRules = $this->recordRules();
        $recipientRules = $this->recipientRules($requestTypes);

        return [
            ...$recordRules,
            ...$recipientRules,
        ];
    }
}
