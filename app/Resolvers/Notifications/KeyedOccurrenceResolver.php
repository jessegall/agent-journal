<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Dtos\Support\NotificationKeySelection;
use App\Notifications\Models\NotificationOccurrence;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The occurrence of the key, when it was delivered before.
 *
 * @extends AbstractResolver<Option<NotificationOccurrence>>
 */
final class KeyedOccurrenceResolver extends AbstractResolver
{
    /**
     * @param  NotificationOccurrenceResolver<Option<NotificationOccurrence>>  $occurrence
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(NotificationOccurrenceResolver::KEYED)]
        private readonly NotificationOccurrenceResolver $occurrence,

    ) {}

    /**
     * The resolver of the key's occurrence.
     */
    public static function of(string $key): self
    {
        $selection = new NotificationKeySelection($key);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<NotificationOccurrence>
     */
    protected function resolveValue(): Option
    {
        return $this->occurrence->resolve();
    }
}
