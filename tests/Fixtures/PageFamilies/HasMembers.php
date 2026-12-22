<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\DataResolver;
use Domain\Core\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;

/**
 * The members of the board its page shows.
 */
trait HasMembers
{
    /**
     * @var LiveProp|list<string>
     */
    #[Computed]
    public LiveProp|array $members {
        get => DataResolver::liveReadOf(static fn (): array => ['members of '.request()->route('board')], [InboxEvent::class]);
    }
}
