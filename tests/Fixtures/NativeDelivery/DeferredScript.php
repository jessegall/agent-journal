<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Inertia\DeferProp;
use Tests\Fixtures\LivePageProps\NoteResolver;

/**
 * Reads its script only when the page loads that defer group.
 */
final class DeferredScript extends PageObject
{
    public function __construct(
        #[DataResolver(NoteResolver::class, deferGroup: 'script')]
        public readonly DeferProp|string $script,
    ) {}

    public function component(): string
    {
        return 'native/DeferredScript';
    }
}
