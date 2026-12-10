<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\Web\Concerns\ParsesCommentsPage;
use App\Support\Reads\Dtos\PageSize;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What a document or report page asks of the record's comments and text: the comment its list goes on after, a
 * comment's place, a version's sections and lines.
 *
 * @deprecated
 */
#[Scoped]
final class RecordPageRequest extends FormRequest
{
    use ParsesCommentsPage;
    use ParsesOptionalInput;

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
            'anchor' => [
                'required_with:revision',
                'string',
                'max:64',
            ],
            'revision' => [
                'required_with:anchor',
                'integer',
                'min:1',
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
        return $this->optionalStringList('commentLocation');
    }

    /**
     * The revision a comment anchor is asked for, by the comment's id, none or one.
     *
     * @return array<string, string>
     */
    public function anchorRevisions(): array
    {
        if (! $this->filled('anchor')) {
            return [];
        }

        return [$this->string('anchor')->toString() => (string) $this->integer('revision')];
    }

    /**
     * The version whose sections the page asked for, none or one.
     *
     * @return list<string>
     */
    public function sectionsVersions(): array
    {
        return $this->optionalStringList('sectionsVersion');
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
