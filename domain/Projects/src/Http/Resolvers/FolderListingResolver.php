<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\SystemBridge\Exceptions\FolderRefused;
use App\Engine\SystemBridge\Exceptions\SystemBridgeUnreachable;
use App\Engine\SystemBridge\SystemBridge;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Data\FolderListingData;
use Illuminate\Http\Request;

/**
 * The folders in the folder a partial reload names, the shared folder when it names none.
 *
 * @implements PageResolver<FolderListingData>
 */
final readonly class FolderListingResolver implements PageResolver
{
    public const string PATH = 'path';

    public function __construct(private Request $request, private SystemBridge $bridge) {}

    /**
     * The folders in the folder, or why the bridge could not show them.
     */
    public function resolve(): FolderListingData
    {
        $path = $this->requestedPath();

        try {
            return new FolderListingData($path, $this->bridge->foldersIn($path));
        } catch (FolderRefused|SystemBridgeUnreachable $refusal) {
            return new FolderListingData($path, [], $refusal->getMessage());
        }
    }

    /**
     * The folder the reload names, the shared folder when it names none.
     */
    private function requestedPath(): string
    {
        $path = $this->request->string(self::PATH)->toString();

        return $path === '' ? $this->bridge->homeFolder() : $path;
    }
}
