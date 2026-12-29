<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Domain\Core\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page whose values name their types in every order.
 */
final class TypeOrderPage extends PageObject
{
    #[DataResolver(ActorReader::class)]
    public ClosureLazy|string $readerActor;

    #[DataResolver(WordReader::class)]
    public ClosureLazy|string $readerWord;

    #[DataResolver(WordReader::class)]
    public LiveProp|string $liveReaderWord;

    #[DataResolver(WordResolver::class)]
    public ClosureLazy|string $lazyFirst;

    #[DataResolver(WordResolver::class)]
    public string|ClosureLazy $lazyLast;

    #[DataResolver(WordResolver::class)]
    public string|ClosureLazy|null $lazyBetween;

    #[DataResolver(WordResolver::class, reloadSignals: [InboxEvent::class])]
    public LiveProp|string $liveFirst;

    #[DataResolver(WordResolver::class, reloadSignals: [InboxEvent::class])]
    public string|LiveProp $liveLast;

    #[DataResolver(WordResolver::class, reloadSignals: [InboxEvent::class])]
    public ClosureLazy|LiveProp|string $lazyBeforeLive;

    #[DataResolver(WordResolver::class)]
    public string|OptionalProp $optionalLast;

    #[Override]
    public function component(): string
    {
        return 'words/Index';
    }
}
