<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Scripts;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Profiles\Dtos\RunScriptTestInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<RunScriptTestInput>
 *
 * @deprecated
 */
#[Scoped]
final class RunScriptTestRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return RunScriptTestInput::class;
    }
}
