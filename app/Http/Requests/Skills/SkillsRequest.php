<?php

declare(strict_types=1);

namespace App\Http\Requests\Skills;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use App\Skills\Data\SkillKey;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Skills page's route: the skill read beside the list, named by its key, or none on the list's own address.
 */
final class SkillsRequest extends FormRequest
{
    use ReadsRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function isShowingOne(): bool
    {
        return $this->hasRouteValue('skill');
    }

    public function shownKey(): SkillKey
    {
        return SkillKey::fromString($this->routeText('skill'));
    }
}
