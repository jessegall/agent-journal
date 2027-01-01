<?php

declare(strict_types=1);

namespace Domain\Code\Http\Requests\Concerns;

use App\Engine\Options\Option;
use Domain\Code\Data\CodeSearchData;
use Domain\Projects\Dto\ProjectQuestion;

/**
 * Reads which folders, files and search an editor asks for, by their paths from the project; an empty path is the project itself.
 */
trait AsksForFiles
{
    /**
     * The most folders one request asks for.
     */
    private const int MOST_FOLDERS = 50;

    /**
     * The most files one request asks for, as each can be a picture of 2 MB that is kept for a moment.
     */
    private const int MOST_FILES = 10;

    private const int LONGEST_PATH = 4096;

    /**
     * The most bytes of what is typed in a search, the most bytes of the name of a search, and of a cursor.
     */
    private const int LONGEST_QUERY = 512;

    private const int LONGEST_HANDLE = 40;

    private const int LONGEST_CURSOR = 100;

    private const int MOST_RECENT = 10;

    private const int MOST_CHOICES = 20;

    /**
     * {@inheritDoc}
     */
    final public function questions(): array
    {
        return [
            ...array_map(ProjectQuestion::folder(...), $this->pathsIn('folders')),
            ...array_map(ProjectQuestion::file(...), $this->pathsIn('files')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    final public function openPath(): Option
    {
        return Option::fromValue($this->route('path'))->map(strval(...));
    }

    /**
     * {@inheritDoc}
     */
    final public function fetchesProgramAgain(): bool
    {
        return $this->boolean('again');
    }

    /**
     * {@inheritDoc}
     */
    final public function search(): Option
    {
        return $this->optionalString('search.handle')->map(fn (string $handle): CodeSearchData => new CodeSearchData(
            handle: $handle,
            query: $this->string('search.query')->toString(),
            recent: array_values(array_map(strval(...), $this->array('search.recent'))),
            folder: $this->optionalString('search.folder'),
            near: $this->optionalString('search.near'),
            cursor: $this->optionalString('search.cursor'),
            withBuilt: $this->boolean('search.built'),
            again: $this->boolean('search.again'),
            inText: $this->boolean('search.text'),
            matchCase: $this->boolean('search.matchCase'),
            wholeWords: $this->boolean('search.wholeWords'),
            usagesOf: $this->optionalString('search.usagesOf'),
            line: $this->integer('search.line'),
            column: $this->integer('search.column'),
            choice: $this->integer('search.choice'),
            ending: $this->optionalString('search.ending'),
        ));
    }

    /**
     * {@inheritDoc}
     */
    final public function givesUpSearch(): bool
    {
        return $this->boolean('giveUp');
    }

    /**
     * {@inheritDoc}
     */
    final public function keptQuestions(): array
    {
        return [...$this->questions(), ...array_map(ProjectQuestion::search(...), $this->pathsIn('searches'))];
    }

    /**
     * The rules of both lists of paths and of a search.
     *
     * @return array<string, mixed>
     */
    private function pathRules(): array
    {
        $path = ['nullable', 'string', 'max:'.self::LONGEST_PATH];
        $handle = ['string', 'alpha_num', 'max:'.self::LONGEST_HANDLE];

        return [
            'again' => ['boolean'],
            'folders' => ['array', 'list', 'max:'.self::MOST_FOLDERS],
            'folders.*' => $path,
            'files' => ['array', 'list', 'max:'.self::MOST_FILES],
            'files.*' => $path,
            'giveUp' => ['boolean'],
            'searches' => ['array', 'list', 'max:'.self::MOST_FILES],
            'searches.*' => $handle,
            'search' => ['array'],
            'search.handle' => ['required_with:search', ...$handle],
            'search.query' => ['nullable', 'string', 'max:'.self::LONGEST_QUERY],
            'search.folder' => $path,
            'search.near' => $path,
            'search.recent' => ['array', 'list', 'max:'.self::MOST_RECENT],
            'search.recent.*' => ['string', 'max:'.self::LONGEST_PATH],
            'search.cursor' => ['nullable', 'string', 'max:'.self::LONGEST_CURSOR],
            'search.built' => ['boolean'],
            'search.again' => ['boolean'],
            'search.text' => ['boolean'],
            'search.matchCase' => ['boolean'],
            'search.wholeWords' => ['boolean'],
            'search.usagesOf' => $path,
            'search.line' => ['required_with:search.usagesOf', 'integer', 'min:1'],
            'search.column' => ['required_with:search.usagesOf', 'integer', 'min:0'],
            'search.choice' => ['integer', 'min:0', 'max:'.self::MOST_CHOICES],
            'search.ending' => ['nullable', 'string', 'regex:/^\.[a-z0-9]{1,8}$/'],
        ];
    }

    /**
     * The paths in the list, each once.
     *
     * @param  string  $list
     * @return list<string>
     */
    private function pathsIn(string $list): array
    {
        $paths = array_map(strval(...), $this->array($list));

        return array_values(array_unique($paths));
    }
}
