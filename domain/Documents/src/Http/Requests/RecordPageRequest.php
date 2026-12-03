<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Requests;

use App\Http\Requests\Concerns\ReadsChosenTab;
use App\Http\Requests\Web\Concerns\ReadsCommentsPage;
use App\Http\Requests\Web\Concerns\ReadsRouteNumber;
use App\Support\Reads\Dtos\PageSize;
use Domain\Documents\Http\Requests\Concerns\ReadsLibraryFilters;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The number of the document or report a record page shows, from its route, and the comment its list goes on after
 * when the page reads its next comments.
 */
final class RecordPageRequest extends FormRequest
{
    use ReadsChosenTab;
    use ReadsCommentsPage;
    use ReadsLibraryFilters;
    use ReadsRouteNumber;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->libraryRules(),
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
            'tab' => [
                'nullable',
                'string',
                'max:40',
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
        $asked = $this->optionalText('commentLocation');

        if ($asked === null) {
            return [];
        }

        return [$asked];
    }

    /**
     * The version whose sections the page asked for, none or one.
     *
     * @return list<string>
     */
    public function sectionsVersions(): array
    {
        $asked = $this->optionalText('sectionsVersion');

        if ($asked === null) {
            return [];
        }

        return [$asked];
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
    public function textPartsByVersion(): array
    {
        if (! $this->filled('textVersion')) {
            return [];
        }

        return [$this->string('textVersion')->toString() => [
            'firstLine' => $this->firstLine(),
            'lastLine' => $this->lastLine(),
        ]];
    }

    public function documentNumber(): int
    {
        return $this->routeNumber('document');
    }

    public function reportNumber(): int
    {
        return $this->routeNumber('report');
    }

    /**
     * Whether the page's route names a document or a report to read beside the list.
     */
    public function isForRecord(): bool
    {
        return $this->route('document') !== null || $this->isForReport();
    }

    /**
     * Whether the page's route names a report rather than a document.
     */
    public function isForReport(): bool
    {
        return $this->route('report') !== null;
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
        if (! $this->filled('lastLine')) {
            return null;
        }

        return $this->integer('lastLine');
    }
}
