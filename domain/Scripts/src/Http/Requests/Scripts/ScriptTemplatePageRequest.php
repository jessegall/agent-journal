<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests\Scripts;

use App\Deprecated\Http\Requests\Web\TargetFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of one saved template's page: the template its address names.
 *
 * @deprecated
 */
#[Scoped]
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
