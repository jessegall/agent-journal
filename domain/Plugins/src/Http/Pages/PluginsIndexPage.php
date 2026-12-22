<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use App\Models\User;
use Domain\Plugins\Data\PluginGroupData;
use Domain\Plugins\Data\PluginOfferData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Support\PluginOffersReader;
use Domain\Plugins\Http\Support\PluginRowsReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The plugins of the journal for its owner; anyone else reads who the owner is.
 */
#[TypeScript]
#[Route('/plugins', 'plugins.index')]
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
     * Whether the viewer owns the journal, and so may use this page.
     */
    #[Computed]
    public bool $isOwner {
        get => $this->owners->includes($this->current->actor());
    }

    /**
     * The name of the journal's owner, for a viewer who has to ask them.
     */
    #[Computed]
    public string $ownerName {
        get => (string) User::query()->firstOwner()->value('name');
    }

    /**
     * The plugins by group; none for a viewer who does not own the journal.
     *
     * @var LiveProp|list<PluginGroupData>
     */
    #[Computed]
    public LiveProp|array $groups {
        get => DataResolver::liveReadOf(
            fn (): array => $this->isOwner ? $this->rows->groups() : [],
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
        get => DataResolver::lazyReadOf(fn (): array => $this->isOwner ? $this->offers->included() : []);
    }

    /**
     * Where an included package is sent to be staged for its review.
     */
    #[Computed]
    public string $stageHref {
        get => route('plugins.releases.store');
    }

    /**
     * The page that adds a plugin.
     */
    #[Computed]
    public string $addHref {
        get => route('plugins.add.included');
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
}
