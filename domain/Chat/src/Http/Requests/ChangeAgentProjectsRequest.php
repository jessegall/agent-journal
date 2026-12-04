<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\DataFormRequest;
use Domain\Chat\Http\Requests\Dtos\ChangeAgentProjectsInput;

/**
 * @extends DataFormRequest<ChangeAgentProjectsInput>
 */
final class ChangeAgentProjectsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return ChangeAgentProjectsInput::class;
    }
}
