<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\SystemBridge\Contracts\SystemBridge;
use App\Engine\SystemBridge\Exceptions\FolderRefused;
use App\Engine\SystemBridge\Exceptions\SystemBridgeUnreachable;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Data\FolderListingData;
use Domain\Projects\Http\Requests\FolderBrowseRequest;
use Override;

/**
 * The folders in the folder a partial reload names, the shared folder when it names none.
 *
 * @implements PageResolver<FolderListingData>
 */
final readonly class FolderListingResolver implements PageResolver
{
    /**
     * The path.
     */
    public const string PATH = 'path';

    public function __construct(private FolderBrowseRequest $request, private SystemBridge $bridge) {}

    /**
     * The folders in the folder, or why the bridge could not show them.
     */
    #[Override]
    public function resolve(): FolderListingData
    {
        $path = $this->requestedPath();

        try {
            return FolderListingData::from([
                'path' => $path,
                'folders' => $this->bridge->foldersIn($path),
            ]);
        } catch (FolderRefused|SystemBridgeUnreachable $refusal) {
            return FolderListingData::from([
                'path' => $path,
                'failure' => $refusal->getMessage(),
            ]);
        }
    }

    /**
     * The folder the reload names, the shared folder when it names none.
     */
    private function requestedPath(): string
    {
        return $this->request->folderOr($this->bridge->homeFolder());
    }
}
