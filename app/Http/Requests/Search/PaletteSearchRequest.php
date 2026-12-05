<?php

declare(strict_types=1);

namespace App\Http\Requests\Search;

use App\Http\Palette\Data\SearchInput;
use App\Http\Requests\Concerns\ReadsOptionalInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * One read of the palette's search: the scope, page size and continuation in the address, and the searched words in a
 * header of their own, so they never reach the address, the browser's history or the request log.
 */
final class PaletteSearchRequest extends FormRequest
{
    use ReadsOptionalInput;

    /**
     * The header that carries the searched words, URL-encoded.
     */
    public const string WORDS_HEADER = 'X-Journal-Search-Words';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'within' => [
                'nullable',
                'string',
                'max:200',
            ],
            'limit' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'continuation' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function searchInput(): SearchInput
    {
        return SearchInput::validateAndCreate([
            'query' => $this->searchedWords(),
            'within' => $this->optionalString('within'),
            'limit' => $this->optionalInteger('limit'),
            'continuation' => $this->optionalString('continuation'),
        ]);
    }

    private function searchedWords(): string
    {
        $encoded = (string) $this->header(self::WORDS_HEADER);

        return rawurldecode($encoded);
    }
}
