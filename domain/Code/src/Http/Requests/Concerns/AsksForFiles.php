<?php

declare(strict_types=1);

namespace Domain\Code\Http\Requests\Concerns;

use Domain\Projects\Dto\ProjectQuestion;

/**
 * Reads which folders and files an editor asks for, by their paths from the project; an empty path is the project itself.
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
     * The rules of both lists of paths.
     *
     * @return array<string, mixed>
     */
    private function pathRules(): array
    {
        $path = ['nullable', 'string', 'max:'.self::LONGEST_PATH];

        return [
            'folders' => ['array', 'list', 'max:'.self::MOST_FOLDERS],
            'folders.*' => $path,
            'files' => ['array', 'list', 'max:'.self::MOST_FILES],
            'files.*' => $path,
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
