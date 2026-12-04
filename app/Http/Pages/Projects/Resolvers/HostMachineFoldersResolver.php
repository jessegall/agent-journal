<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Resources\HostMachineFolderResource;

/**
 * The folders linked from other machines, each with its project, its machine's name and its path there; the page is
 * the owner's alone, so the paths reach no one else.
 *
 * @extends Resolver<list<HostMachineFolderResource>>
 */
final class HostMachineFoldersResolver extends Resolver
{
    /**
     * @return list<HostMachineFolderResource>
     */
    public function resolve(): array
    {
        return array_map(fn (HostMachineFolder $folder) => $folder->asResource(), HostMachineFolder::findLinked());
    }
}
