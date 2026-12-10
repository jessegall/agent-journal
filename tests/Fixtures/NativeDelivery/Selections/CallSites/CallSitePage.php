<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\CallSites;

use Inertia\OptionalProp;

/**
 * A page whose panel holds its items, and the same items as a root of their own, selected through every call site.
 */
final class CallSitePage
{
    public const string COMPONENT = 'CallSites/Failing';

    /**
     * @param  OptionalProp|array{items: list<string>}  $panel
     * @param  OptionalProp|list<string>  $items
     */
    public function __construct(
        public readonly OptionalProp|array $panel,
        public readonly OptionalProp|array $items,
    ) {}
}
