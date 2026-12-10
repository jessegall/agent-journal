<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Chat\Http\Requests\Dtos\ChangeAgentProjectsInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<ChangeAgentProjectsInput>
 *
 * @deprecated
 */
#[Scoped]
final class ChangeAgentProjectsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ChangeAgentProjectsInput::class;
    }
}
