<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests\Scripts;

use Domain\Scripts\Models\ScriptTemplate;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class RenameScriptTemplateRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => [
            'required',
            'string',
            'max:'.ScriptTemplate::NAME_LIMIT,
        ]];
    }

    public function name(): string
    {
        return $this->string('name')->value();
    }
}
