<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Share;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\Resolvers\ShareDataResolver;
use App\Deprecated\Http\Pages\Share\Data\SharePageTargetData;
use App\Deprecated\Http\Pages\Share\Resolvers\ShareControlsDataResolver;
use App\Deprecated\Http\Pages\Share\Resolvers\SharePageTargetDataResolver;
use App\Deprecated\Http\Pages\Share\Resolvers\ShareRuntimeDataResolver;
use App\Deprecated\Sharing\Data\ShareControlsSectionData;
use App\Deprecated\Sharing\Data\ShareRuntimeData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every page of one share or proposal: its header, what the viewer may do with it, how its tunnel runs, and its tabs,
 * each tab a page of its own at its own address.
 *
 * @deprecated
 */
abstract class SharePageLayout extends PageObject implements TabPageProvider
{
    public const string COMPONENT = 'sharing/Share';

    #[DataResolver(SharePageTargetDataResolver::class)]
    public ClosureLazy|SharePageTargetData $target;

    #[Hidden, FromContainer(ShareDataResolver::class)]
    public ShareDataResolver $shareRecord;

    #[DataResolver(ShareControlsDataResolver::class)]
    public ClosureLazy|ShareControlsSectionData $controls;

    #[DataResolver(ShareRuntimeDataResolver::class)]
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
