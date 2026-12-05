<?php

declare(strict_types=1);

namespace App\Http\Layouts\Share;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\PageObject;
use App\Http\Pages\Share\Data\SharePageTargetData;
use App\Http\Pages\Share\Resolvers\ShareControlsResolver;
use App\Http\Pages\Share\Resolvers\SharePageTargetResolver;
use App\Http\Pages\Share\Resolvers\ShareRuntimeResolver;
use App\Sharing\Data\ShareControlsSectionData;
use App\Sharing\Data\ShareRuntimeData;
use Spatie\LaravelData\Attributes\Computed;

/**
 * Every page of one share or proposal: its header, what the viewer may do with it, how its tunnel runs, and its tabs,
 * each tab a page of its own at its own address.
 */
abstract class SharePageLayout extends PageObject implements TabPageProvider
{
    use ProvidesChildPages;

    public const string COMPONENT = 'sharing/Share';

    #[Resolver(SharePageTargetResolver::class)]
    public SharePageTargetData $target;

    #[Resolver(ShareControlsResolver::class)]
    public ShareControlsSectionData $controls;

    #[Resolver(ShareRuntimeResolver::class)]
    public ShareRuntimeData $runtime;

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
        $noun = $this->target->isProposal ? 'Proposal' : 'Share';

        return "{$noun} {$this->target->number}";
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
