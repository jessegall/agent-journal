<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Requests;

use App\Http\Requests\DataFormRequest;
use Domain\Problems\Dtos\BrowserError;

/**
 * An error the owner's browser reports: its message and source.
 *
 * @extends DataFormRequest<BrowserError>
 */
final class RecordBrowserErrorRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return BrowserError::class;
    }
}
