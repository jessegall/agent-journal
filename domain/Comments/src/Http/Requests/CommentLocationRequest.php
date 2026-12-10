<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Requests;

use App\Deprecated\Http\Requests\DataFormRequest;
use Domain\Comments\Dtos\CommentLocationRead;
use Illuminate\Container\Attributes\Scoped;

/**
 * Where one comment of a record points, with an optional span of lines to read instead of the default window.
 *
 * @extends DataFormRequest<CommentLocationRead>
 *
 * @deprecated
 */
#[Scoped]
final class CommentLocationRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return CommentLocationRead::class;
    }
}
