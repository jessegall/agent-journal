<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\Concerns\ReadsOptionalInput;
use App\Http\Requests\Web\Concerns\ReadsCommentsPage;
use App\Support\Reads\Dtos\PageSize;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What a document or report page asks of the record's comments and text: the comment its list goes on after, a
 * comment's place, a version's sections and lines.
 */
final class RecordPageRequest extends FormRequest
{
    use ReadsCommentsPage;
    use ReadsOptionalInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'commentsAfter' => [
                'nullable',
                'string',
                'max:64',
            ],
            'commentLocation' => [
                'nullable',
                'string',
                'max:64',
            ],
            'sectionsVersion' => [
                'nullable',
                'string',
                'max:64',
            ],
            'textVersion' => [
                'nullable',
                'string',
                'max:64',
            ],
            'firstLine' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'lastLine' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    /**
     * The comment whose location the page asked for, none or one.
     *
     * @return list<string>
     */
    public function commentIdsToLocate(): array
    {
        $requested = $this->optionalString('commentLocation');

        if ($requested === null) {
            return [];
        }

        return [$requested];
    }

    /**
     * The version whose sections the page asked for, none or one.
     *
     * @return list<string>
     */
    public function sectionsVersions(): array
    {
        $requested = $this->optionalString('sectionsVersion');

        if ($requested === null) {
            return [];
        }

        return [$requested];
    }

    /**
     * How many sections one read of them holds.
     */
    public function sectionsPageSize(): PageSize
    {
        return PageSize::of(100);
    }

    /**
     * The lines of a version the page asked for, by version, none or one.
     *
     * @return array<string, array{firstLine: int, lastLine: int|null}>
     */
    public function textExcerptsByVersion(): array
    {
        if (! $this->filled('textVersion')) {
            return [];
        }

        return [$this->string('textVersion')->toString() => [
            'firstLine' => $this->firstLine(),
            'lastLine' => $this->lastLine(),
        ]];
    }

    private function firstLine(): int
    {
        if (! $this->filled('firstLine')) {
            return 1;
        }

        return $this->integer('firstLine');
    }

    private function lastLine(): int|null
    {
        return $this->optionalInteger('lastLine');
    }
}
