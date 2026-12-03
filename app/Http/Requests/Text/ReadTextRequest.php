<?php

declare(strict_types=1);

namespace App\Http\Requests\Text;

use App\Http\Requests\DataFormRequest;
use App\Records\Reads\Dtos\TextRead;

/**
 * A bounded read of one version of a record's text: a span of lines, or one section by its number or heading.
 *
 * @extends DataFormRequest<TextRead>
 */
final class ReadTextRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return TextRead::class;
    }
}
