<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Http\AppContext\Resolvers\InstallationDataResolver;
use App\Http\AppContext\Resolvers\NavigationDataResolver;
use App\Http\AppContext\Resolvers\SearchResultsResolver;
use App\Http\AppContext\Resolvers\ShellDataResolver;
use App\Http\AppContext\Resolvers\ViewerDataResolver;
use App\Http\Attributes\DataResolver;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every signed-in page receives beside its own props: the installation, the viewer and the frame's texts, sent
 * once per client, and the side navigation of the page.
 */
#[TypeScript]
final class AppContextData extends Data
{
    #[DataResolver(InstallationDataResolver::class)]
    public OnceProp|InstallationData $installation;

    #[DataResolver(ViewerDataResolver::class)]
    public OnceProp|ViewerData $viewer;

    #[DataResolver(ShellDataResolver::class)]
    public OnceProp|ShellData $shell;

    #[DataResolver(NavigationDataResolver::class)]
    public NavigationData $navigation;

    /**
     * The records the search palette lists for the words a partial reload sends; read only when asked for.
     *
     * @var list<SearchResultData>
     */
    #[DataResolver(SearchResultsResolver::class)]
    #[DataCollectionOf(SearchResultData::class)]
    public OptionalProp|array $searchResults;

    /**
     * The drivers an agent may start on; none until drivers are rebuilt as a page part.
     *
     * @var list<array<string, mixed>>
     */
    public array $drivers = [];

    /**
     * The accounts a start may use; none until accounts are rebuilt as a page part.
     *
     * @var list<array<string, mixed>>
     */
    public array $startAccounts = [];

    /**
     * The projects the viewer may choose from; none until projects are rebuilt as a page part.
     *
     * @var list<array<string, mixed>>
     */
    public array $projects = [];

    public string|null $selectedProject = null;

    /**
     * The context as the props every page shares, each a top-level prop of its own.
     *
     * @return array<string, mixed>
     */
    public function props(): array
    {
        return [
            'installation' => $this->installation,
            'viewer' => $this->viewer,
            'shell' => $this->shell,
            'navigation' => $this->navigation,
            'searchResults' => $this->searchResults,
            'drivers' => $this->drivers,
            'startAccounts' => $this->startAccounts,
            'projects' => $this->projects,
            'selectedProject' => $this->selectedProject,
        ];
    }
}
