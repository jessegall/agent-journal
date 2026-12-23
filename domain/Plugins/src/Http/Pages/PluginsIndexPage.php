<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginGroupData;
use Domain\Plugins\Data\PluginOfferData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Requests\PluginIndexRequest;
use Domain\Plugins\Http\Support\PluginOffersReader;
use Domain\Plugins\Http\Support\PluginRowsReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The plugins of the journal for its owner; anyone else reads who the owner is.
 */
#[TypeScript]
#[Route('/plugins', 'plugins.index')]
#[PageRequest(PluginIndexRequest::class)]
final class PluginsIndexPage extends PluginsPageLayout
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
     * The plugins by group; none for a viewer who is no owner of the journal.
     *
     * @var LiveProp|list<PluginGroupData>
     */
    #[Computed]
    public LiveProp|array $groups {
        get => DataResolver::liveReadOf(
            fn (): array => $this->isViewedByOwner() ? $this->rows->groups() : [],
            [PluginEvent::class],
        );
    }

    /**
     * The packages the journal ships, offered while there is no plugin.
     *
     * @var ClosureLazy|list<PluginOfferData>
     */
    #[Computed]
    public ClosureLazy|array $included {
        get => DataResolver::lazyReadOf(fn (): array => $this->isViewedByOwner() ? $this->offers->included() : []);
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
}
