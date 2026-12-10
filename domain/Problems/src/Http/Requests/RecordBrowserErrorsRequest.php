<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Requests;

use App\Http\Requests\DataFormRequest;
use Domain\Problems\Dtos\BrowserErrorReport;
use Illuminate\Container\Attributes\Scoped;

/**
 * The errors the owner's browser reports at once, each with its message and source.
 *
 * @extends DataFormRequest<BrowserErrorReport>
 *
 * @deprecated
 */
#[Scoped]
final class RecordBrowserErrorsRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return BrowserErrorReport::class;
    }
}
