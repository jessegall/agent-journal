<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Skills;

use App\Deprecated\Skills\Enums\SkillAccess;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What one profile's agents get of a skill: no access, access, or mandatory.
 *
 * @deprecated
 */
#[Scoped]
final class SetSkillAccessRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'access' => [
                'required',
                Rule::enum(SkillAccess::class),
            ],
        ];
    }

    public function access(): SkillAccess
    {
        return $this->enum('access', SkillAccess::class, SkillAccess::Access);
    }
}
