<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\DataResolver;
use Domain\Core\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;

/**
 * The tasks of the board.
 */
final class BoardTasksPage extends BoardPageLayout
{
    /**
     * @var LiveProp|list<string>
     */
    #[Computed]
    public LiveProp|array $tasks {
        get => DataResolver::liveReadOf(static fn (): array => ['tasks of '.request()->route('board')], [InboxEvent::class]);
    }
}
