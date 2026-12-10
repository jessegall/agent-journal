<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log;

use App\Deprecated\Http\Requests\DataFormRequest;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * The filters the request log section shows, read from its address and checked against RequestLogPageInput's rules.
 *
 * @extends DataFormRequest<RequestLogPageInput>
 *
 * @deprecated
 */
#[Scoped]
final class RequestLogRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return RequestLogPageInput::class;
    }
}
