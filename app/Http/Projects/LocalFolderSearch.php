<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Projects\Data\FolderSearchData;
use App\Projects\Dtos\FolderSearchRequest;
use App\Projects\Dtos\FolderSearchResult;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use JsonException;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * The installation owner's current folder search and the result the updater returned.
 */
final readonly class LocalFolderSearch
{
    private const string REQUEST = 'folder-search.request.json';

    private const string STARTED = 'folder-search.started';

    private const string RESULT = 'folder-search.result.json';

    private const int PICKUP_LIMIT = 60;

    private const int SEARCH_LIMIT = 180;

    public function __construct(
        private Files $files,
        #[Config('project-exports.folder_search_directory')]
        private string $folder,
    ) {}

    public function start(string $name, string $within): void
    {
        $request = [
            'id' => (string) Str::ulid(),
            'name' => $name,
            'within' => $within,
            'requestedAt' => time(),
        ];

        $this->files->write($this->path(self::REQUEST), json_encode($request, JSON_THROW_ON_ERROR));
    }

    public function current(): FolderSearchData|null
    {
        $request = $this->request();

        if ($request === null) {
            return null;
        }

        $result = $this->result();
        $started = $this->files->readWhenPresent($this->path(self::STARTED))->getOrElse('');
        $age = time() - $request->requestedAt;
        $id = $request->id;
        $hasResult = $result !== null && $result->id === $id && $age < self::SEARCH_LIMIT;

        return FolderSearchData::from([
            'id' => $id,
            'name' => $request->name,
            'status' => match (true) {
                $age >= self::SEARCH_LIMIT => 'expired',
                $hasResult => 'finished',
                $age >= self::PICKUP_LIMIT && $started !== $id => 'not_started',
                default => 'searching',
            },
            'paths' => $hasResult ? $result->paths : [],
            'failedRoots' => $hasResult ? $result->failedRoots : [],
            'shouldNarrow' => $hasResult && $result->shouldNarrow,
        ]);
    }

    private function request(): FolderSearchRequest|null
    {
        $json = $this->read(self::REQUEST);

        return self::readable(fn () => FolderSearchRequest::from(json_decode($json, true, flags: JSON_THROW_ON_ERROR)));
    }

    private function result(): FolderSearchResult|null
    {
        $json = $this->read(self::RESULT);

        return self::readable(fn () => FolderSearchResult::from(json_decode($json, true, flags: JSON_THROW_ON_ERROR)));
    }

    /**
     * The value a search file holds; none while the file is missing, half written or of another shape.
     *
     * @template TValue of Dto
     *
     * @param  Closure(): TValue  $decode
     * @return TValue|null
     */
    private static function readable(Closure $decode): Dto|null
    {
        try {
            return $decode();
        } catch (JsonException|CannotCreateData|TypeError) {
            return null;
        }
    }

    private function read(string $path): string
    {
        return $this->files->readWhenPresent($this->path($path))->getOrElse('null');
    }

    private function path(string $path): FilePath
    {
        return FilePath::in(RootFolder::Project, $this->folder.'/'.$path);
    }
}
