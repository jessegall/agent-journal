<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\DataResolver;
use Domain\Core\Inboxes\Events\InboxEvent;
use App\Http\Pages\PageObject;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;

/**
 * The list every list page extends, which leaves open what it lists.
 */
abstract class ListLayout extends PageObject
{
    /**
     * @var LiveProp|list<string>
     */
    #[Computed]
    public LiveProp|array $results {
        get => DataResolver::liveReadOf($this->query(...), [InboxEvent::class]);
    }

    #[Computed]
    public string $frame {
        get => static::class;
    }

    #[Override]
    public function component(): string
    {
        return 'list/Index';
    }

    /**
     * The records the page lists.
     *
     * @return list<string>
     */
    abstract protected function query(): array;
}
