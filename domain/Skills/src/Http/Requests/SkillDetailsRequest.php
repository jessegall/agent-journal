<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class SkillDetailsRequest extends SkillRequest
{
    /**
     * The words of a trigger the address names, to read their forms.
     *
     * @return list<string>
     */
    public function typedWords(): array
    {
        return array_values(array_filter((array) $this->query('words', []), is_string(...)));
    }
}
