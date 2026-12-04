<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use App\Http\Requests\DataFormRequest;
use App\Scripts\Dtos\ScriptTemplateLoad;

/**
 * @extends DataFormRequest<ScriptTemplateLoad>
 */
final class LoadScriptTemplateRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ScriptTemplateLoad::class;
    }
}
