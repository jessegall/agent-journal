<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\DataResolver;
use Domain\Core\Inboxes\Events\InboxEvent;
use App\Http\Pages\PageObject;
use Inertia\AlwaysProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A shelf with a prop of every type that its pages share.
 */
abstract class ShelfPageLayout extends PageObject
{
    #[Computed]
    public LiveProp|string $live {
        get => DataResolver::liveReadOf(self::valueOf('live'), [InboxEvent::class]);
    }

    #[Computed]
    public ClosureLazy|string $lazy {
        get => Lazy::closure(self::valueOf('lazy'));
    }

    #[Computed]
    public OnceProp|string $once {
        get => new OnceProp(self::valueOf('once'));
    }

    #[Computed]
    public AlwaysProp|string $always {
        get => new AlwaysProp(self::valueOf('always'));
    }

    #[Computed]
    public OptionalProp|string $optional {
        get => new OptionalProp(self::valueOf('optional'));
    }

    /**
     * @var ScrollProp<array{data: list<string>}>|array{data: list<string>}
     */
    #[Computed]
    public ScrollProp|array $list {
        get => new ScrollProp(
            static fn (): array => ['data' => [self::valueOf('list')()]],
            'data',
            static fn (): PagesOfOne => new PagesOfOne(),
        );
    }

    #[Computed]
    public string $plain {
        get => static::class;
    }

    #[Override]
    public function component(): string
    {
        return 'shelf/Index';
    }

    /**
     * Reads the value of the prop, which names the shelf it is of.
     *
     * @return callable(): string
     */
    final protected static function valueOf(string $name): callable
    {
        return static fn (): string => $name.' of '.request()->route('shelf');
    }
}
