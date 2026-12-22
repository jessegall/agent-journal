<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Projects\Contracts\ProjectFolderList;
use App\Http\AppContext\ShellData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The texts and addresses of the frame around every page.
 *
 * @implements PageResolver<ShellData>
 */
final readonly class ShellDataResolver implements PageResolver
{
    public function __construct(
        private UrlGenerator $urls,
        private DomainRegistry $domains,
        private Journal $journal,
    ) {}

    /**
     * The frame's texts, with the sign-out address the folder of every domain that runs, and where the projects stand.
     */
    #[Override]
    public function resolve(): ShellData
    {
        $signOut = $this->urls->route('logout', absolute: false);

        $owners = array_map(
            static fn (Domain $domain): string => DomainFolder::of($domain::class),
            $this->domains->domains(),
        );

        $folders = [];

        foreach ($this->journal->extensions()->implementing(ProjectFolderList::class)->make() as $list) {
            $folders = [...$folders, ...$list->folders()];
        }

        return ShellData::withSignOut($signOut, $owners, $folders);
    }
}
