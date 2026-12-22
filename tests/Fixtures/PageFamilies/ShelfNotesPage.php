<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use Inertia\DeferProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Computed;

/**
 * The notes of the shelf, with props of its own that come later.
 */
final class ShelfNotesPage extends ShelfPageLayout
{
    #[Computed]
    public DeferProp|string $summary {
        get => new DeferProp(self::valueOf('summary'));
    }

    #[Computed]
    public OptionalProp|string $details {
        get => new OptionalProp(self::valueOf('details'));
    }

    /**
     * @var ScrollProp<array{data: list<string>}>|array{data: list<string>}
     */
    #[Computed]
    public ScrollProp|array $notes {
        get => new ScrollProp(
            static fn (): array => ['data' => [self::valueOf('notes')()]],
            'data',
            static fn (): PagesOfOne => new PagesOfOne(),
        );
    }
}
