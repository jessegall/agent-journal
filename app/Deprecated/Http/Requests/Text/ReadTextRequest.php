<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Text;

use App\Deprecated\Http\Requests\DataFormRequest;
use App\Deprecated\Records\Reads\Dtos\TextRead;
use Illuminate\Container\Attributes\Scoped;

/**
 * A bounded read of one version of a record's text: a span of lines, or one section by its number or heading.
 *
 * @extends DataFormRequest<TextRead>
 *
 * @deprecated
 */
#[Scoped]
final class ReadTextRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return TextRead::class;
    }
}
