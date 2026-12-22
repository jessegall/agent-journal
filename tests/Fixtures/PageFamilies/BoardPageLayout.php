<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\DataResolver;
use Domain\Core\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;

/**
 * One board beside the list, with the pages that open over it.
 */
abstract class BoardPageLayout extends BoardsLayout
{
    use HasMembers;

    #[Computed]
    public LiveProp|string $header {
        get => DataResolver::liveReadOf(static fn (): string => 'board '.request()->route('board'), [InboxEvent::class]);
    }

    /**
     * Which page of the board is open.
     */
    #[Computed]
    public string $tab {
        get => static::class;
    }
}
