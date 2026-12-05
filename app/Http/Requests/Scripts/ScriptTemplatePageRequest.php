<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use App\Http\Requests\Web\TargetFormRequest;

/**
 * The request of one saved template's page: the template its address names.
 */
final class ScriptTemplatePageRequest extends TargetFormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    protected function targetParameter(): string
    {
        return 'template';
    }
}
