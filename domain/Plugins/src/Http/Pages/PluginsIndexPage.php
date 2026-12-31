<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginListItemData;
use Domain\Plugins\Data\PluginOfferData;
use Domain\Plugins\Enums\PluginSection;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Events\PluginUpdateEvent;
use Domain\Plugins\Http\Filters\PluginListFilter;
use Domain\Plugins\Http\Requests\PluginIndexRequest;
use Domain\Plugins\Http\Support\PluginOffersReader;
use Domain\Plugins\Http\Support\PluginRowsReader;
use Domain\Plugins\Models\Plugin;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The plugins of the journal for its owner, those that need them first; anyone else reads who the owner is.
 *
 * @extends ListPageLayout<Plugin>
 */
#[TypeScript]
#[Route('/plugins', 'plugins.index')]
#[PageRequest(PluginIndexRequest::class)]
final class PluginsIndexPage extends ListPageLayout
{
    #[Hidden, FromContainer(PluginRowsReader::class)]
    public PluginRowsReader $rows;

    #[Hidden, FromContainer(PluginOffersReader::class)]
    public PluginOffersReader $offers;

    #[Hidden, FromContainer(JournalOwners::class)]
    public JournalOwners $owners;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * The ids of the plugins that wait for the owner, read with the plugins.
     *
     * @var list<string>
     */
    private array $waitingIds;

    /**
     * Whether the viewer is an owner of the journal, for whom this page is.
     */
    #[Computed]
    public ClosureLazy|bool $isOwner {
        get => Lazy::closure($this->isViewedByOwner(...));
    }

    /**
     * The name of the journal's owner, for a viewer who is none.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $ownerName {
        get => DataResolver::lazyReadOf($this->nameOfOwner(...));
    }

    /**
     * The plugins the journal includes, offered while there is no plugin; none when their list cannot be read.
     *
     * @var LiveProp|list<PluginOfferData>
     */
    #[Computed]
    public LiveProp|array $included {
        get => DataResolver::liveReadOf($this->readIncluded(...), [PluginEvent::class]);
    }

    /**
     * Where an included package is sent to be staged for its review.
     */
    #[Computed]
    public ClosureLazy|string $stageHref {
        get => Lazy::closure(fn (): string => route('plugins.releases.store'));
    }

    /**
     * The page that adds a plugin.
     */
    #[Computed]
    public ClosureLazy|string $addHref {
        get => Lazy::closure(fn (): string => route('plugins.add.included'));
    }

    /**
     * The included plugins, read only for an owner of a journal that has no plugin yet.
     *
     * @return list<PluginOfferData>
     */
    private function readIncluded(): array
    {
        if (! $this->isViewedByOwner() || Plugin::query()->exists()) {
            return [];
        }

        return $this->offers->included()->offers;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/Index';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('plugins.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        if (! $this->isViewedByOwner()) {
            $this->waitingIds = [];

            return new ListQuery(Plugin::query()->whereKey([]));
        }

        $this->waitingIds = $this->rows->waitingIds();

        $encodedIds = json_encode($this->waitingIds, JSON_THROW_ON_ERROR);

        return new ListQuery(Plugin::query()->startingWith($encodedIds)->listed());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function resultReloadSignals(): array
    {
        return [PluginEvent::class, PluginUpdateEvent::class];
    }

    /**
     * {@inheritDoc}
     *
     * @param  Plugin  $record
     * @return PluginListItemData
     */
    #[Override]
    protected function itemOf(object $record): ListPageItemData
    {
        return $this->rows->itemOf($record);
    }

    /**
     * The plugins that wait for the owner, and the others.
     */
    #[Override]
    protected function sections(int $total): array
    {
        $waiting = Plugin::query()->whereKey($this->waitingIds);

        $this->filterIn(PluginListFilter::class)->filter($waiting);

        $waitingCount = $waiting->containingWords($this->searchWords())->count();

        return [
            ListSectionData::of(PluginSection::NeedsYou, PluginSection::NeedsYou->label(), $waitingCount),
            ListSectionData::of(PluginSection::Installed, PluginSection::Installed->label(), $total - $waitingCount),
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @param  Plugin  $record
     * @return Option<PluginSection>
     */
    #[Override]
    protected function sectionOf(object $record): Option
    {
        if (in_array($record->id, $this->waitingIds, true)) {
            return new Some(PluginSection::NeedsYou);
        }

        return new Some(PluginSection::Installed);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): Option
    {
        return new Some(PluginListFilter::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Plug,
            'title' => __('plugins.frontend.index.none'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function hasCards(): bool
    {
        return false;
    }

    /**
     * No landing page: the list takes the whole width, as a plugin opens on a page of its own.
     *
     * @return Option<ListLandingData>
     */
    #[Override]
    protected function landing(): Option
    {
        return None::create();
    }

    /**
     * None: there is no landing page to read again.
     *
     * @return list<class-string>
     */
    #[Override]
    protected function landingReloadSignals(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('plugins.index');
    }

    /**
     * The name of the first owner of the journal.
     *
     * @return Option<string>
     */
    private function nameOfOwner(): Option
    {
        return $this->owners->first()->map(static fn (Actor $owner): string => $owner->name());
    }

    /**
     * Whether the viewer is an owner of the journal.
     */
    private function isViewedByOwner(): bool
    {
        return $this->owners->includes($this->current->actor());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterReloadSignals(): array
    {
        return [PluginEvent::class];
    }
}
