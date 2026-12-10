<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Skills;

use App\Deprecated\Http\Requests\Web\TargetFormRequest;
use App\Deprecated\Skills\Dtos\SkillKey;
use Illuminate\Container\Attributes\Scoped;

/**
 * The Skills page's route: the skill read beside the list, named by its key, or none on the list's own address.
 *
 * @deprecated
 */
#[Scoped]
final class SkillsRequest extends TargetFormRequest
{
    protected function targetParameter(): string
    {
        return 'skill';
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function targetSkillKey(): SkillKey
    {
        return SkillKey::fromString($this->target());
    }
}
