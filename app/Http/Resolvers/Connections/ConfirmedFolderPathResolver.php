<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Connections;

use App\Http\Pages\Resolver;
use App\Projects\Data\FolderSearchData;
use App\Projects\Project\LocalFolderSearch;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The folder path the owner confirmed, once the current search on this machine offered it.
 *
 * @extends Resolver<string>
 */
final class ConfirmedFolderPathResolver extends Resolver
{
    public function __construct(
        private readonly Request $request,
        private readonly LocalFolderSearch $search,
    ) {}

    public function resolve(): string
    {
        $this->request->validate(['id' => ['required', 'ulid'], 'path' => ['required', 'string', 'max:1000']]);
        $path = $this->request->string('path')->value();

        if (! $this->isOffered($this->request->string('id')->value(), $path)) {
            throw ValidationException::withMessages(['path' => 'Choose a folder from the current search.']);
        }

        return $path;
    }

    /**
     * Whether the finished search of that id offered the path.
     */
    private function isOffered(string $searchId, string $path): bool
    {
        $search = $this->search->current();

        return $search instanceof FolderSearchData
            && $search->id === $searchId
            && $search->status === 'finished'
            && in_array($path, $search->paths, true);
    }
}
