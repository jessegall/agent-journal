<?php

declare(strict_types=1);

namespace App\Http\Requests\Assignments;

use App\Actors\Contracts\ActorTypeRegistry;
use App\Http\Requests\Assignments\Concerns\ReadsAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which record to give to whom; a record already held by another is refused by the writer.
 */
#[Scoped]
final class AssignRecordRequest extends FormRequest
{
    use ReadsAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(ActorTypeRegistry $actorTypes): array
    {
        $recordRules = $this->recordRules();
        $recipientRules = $this->recipientRules($actorTypes);

        return [
            ...$recordRules,
            ...$recipientRules,
        ];
    }
}
