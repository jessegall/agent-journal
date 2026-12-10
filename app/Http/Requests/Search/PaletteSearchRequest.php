<?php

declare(strict_types=1);

namespace App\Http\Requests\Search;

use App\Http\Palette\Data\SearchInput;
use App\Http\Requests\DataFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * One read of the palette's search: the scope, page size and continuation in the address, and the searched words in a
 * header of their own, so they never reach the address, the browser's history or the request log.
 *
 * @extends DataFormRequest<SearchInput>
 *
 * @deprecated
 */
#[Scoped]
final class PaletteSearchRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return SearchInput::class;
    }
}
