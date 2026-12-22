<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\DataResolver;
use Domain\Core\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;

/**
 * The shelf alone.
 */
final class ShelfShowPage extends ShelfPageLayout
{
    #[Computed]
    public LiveProp|string $books {
        get => DataResolver::liveReadOf(self::valueOf('books'), [InboxEvent::class]);
    }

    #[Computed]
    public OptionalProp|string $covers {
        get => new OptionalProp(self::valueOf('covers'));
    }
}
