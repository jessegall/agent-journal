<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequestValues;

use App\Agents\Dtos\AgentStart;
use App\Http\Requests\DataFormRequest;

/**
 * A data form request that shapes its input by hand before the value reads it, where a cast or a mapped name belongs.
 *
 * @extends DataFormRequest<AgentStart>
 */
final class ShapedStartRequest extends DataFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['account_id' => strtolower((string) $this->input('account_id'))]);
    }

    protected function dataClass(): string
    {
        return AgentStart::class;
    }
}
