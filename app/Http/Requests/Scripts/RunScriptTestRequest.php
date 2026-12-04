<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use App\Http\Requests\DataFormRequest;
use App\Profiles\Dtos\RunScriptTestInput;

/**
 * @extends DataFormRequest<RunScriptTestInput>
 */
final class RunScriptTestRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return RunScriptTestInput::class;
    }
}
