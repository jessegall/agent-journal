<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Resources\HostMachineFolderResource;
use App\Resolvers\Projects\HostMachineFolderResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folders linked from other machines, each with its project, its machine's name and its path there; the page is
 * the owner's alone, so the paths reach no one else.
 *
 * @extends PageDataResolver<list<HostMachineFolderResource>>
 */
#[Scoped]
final class MachineFoldersResolver extends PageDataResolver
{
    /**
     * @return list<HostMachineFolderResource>
     */
    protected function resolveValue(): array
    {
        return array_map(fn (HostMachineFolder $folder) => $folder->asResource(), array_values(HostMachineFolderResolver::linked()->many()->resolve()->all()));
    }
}
