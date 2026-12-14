<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Http\AppContext\Resolvers\InstallationDataResolver;
use App\Http\AppContext\Resolvers\MenuReplyResolver;
use App\Http\AppContext\Resolvers\NavigationDataResolver;
use App\Http\AppContext\Resolvers\SearchResultsResolver;
use App\Http\AppContext\Resolvers\ShellDataResolver;
use App\Http\AppContext\Resolvers\ViewerDataResolver;
use App\Http\Attributes\DataResolver;
use App\Http\Menus\Data\MenuReplyData;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every signed-in page receives beside its own props: the installation, the viewer and the frame's texts, sent
 * once per client, and the side navigation of the page.
 */
#[TypeScript]
final class AppContextData extends JournalData implements ProvidesInertiaProperties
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
    #[DataCollectionOf(SearchResultData::class)]
    #[DataResolver(SearchResultsResolver::class)]
    public OptionalProp|array $searchResults;

    /**
     * The menu one opening asks for, read only when a menu opens.
     */
    #[DataResolver(MenuReplyResolver::class)]
    public OptionalProp|MenuReplyData $menuReply;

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
     * The context as the props every page shares, each property a top-level prop of its own.
     *
     * @param  RenderContext  $context
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->toArray();
    }
}
