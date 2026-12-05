<?php

declare(strict_types=1);

namespace App\Http\Layouts\Share;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\PageObject;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Pages\Share\Data\SharePageTargetData;
use App\Http\Pages\Share\Resolvers\ShareControlsResolver;
use App\Http\Pages\Share\Resolvers\SharePageTargetResolver;
use App\Http\Pages\Share\Resolvers\ShareRuntimeResolver;
use App\Sharing\Data\ShareControlsSectionData;
use App\Sharing\Data\ShareRuntimeData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every page of one share or proposal: its header, what the viewer may do with it, how its tunnel runs, and its tabs,
 * each tab a page of its own at its own address.
 */
abstract class SharePageLayout extends PageObject implements TabPageProvider
{
    use ProvidesChildPages;

    public const string COMPONENT = 'sharing/Share';

    #[Resolver(SharePageTargetResolver::class)]
    public ClosureLazy|SharePageTargetData $target;

    #[Hidden, FromContainer(ShareResolver::class)]
    public ShareResolver $shareRecord;

    #[Resolver(ShareControlsResolver::class)]
    public ClosureLazy|ShareControlsSectionData $controls;

    #[Resolver(ShareRuntimeResolver::class)]
    public ClosureLazy|ShareRuntimeData $runtime;

    /**
     * The key of the tab this page is.
     */
    #[Computed]
    public string $tab {
        get => $this->tab ??= static::key();
    }

    /**
     * The child's key among the share page's tabs.
     */
    abstract public static function key(): string;

    /**
     * The title of a share's page: Share or Proposal with its number.
     */
    public function title(): string
    {
        $share = $this->shareRecord->resolve();
        $noun = $share->isProposal() ? 'Proposal' : 'Share';

        return "{$noun} {$share->number}";
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
