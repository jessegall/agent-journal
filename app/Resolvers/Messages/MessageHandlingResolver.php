<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Actors\ActorReference;
use App\Messages\Models\MessageHandling;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The MessageHandling records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, MessageHandling>
 *
 * @method MessageHandlingResolver one(string $id)
 * @method MessageHandlingResolver option(string $id)
 * @method MessageHandlingResolver collection(string ...$ids)
 * @method MessageHandlingResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forMessageAndReader(string $messageId, ActorReference $reader)
 */
class MessageHandlingResolver extends ModelResolver
{
    /**
     * @return class-string<MessageHandling>
     */
    public static function modelClass(): string
    {
        return MessageHandling::class;
    }

    /**
     * The reader's grant of the message; none before one was made.
     *
     * @return ScopedRecordSelection<MessageHandling>
     */
    protected static function scopeForMessageAndReader(string $messageId, ActorReference $reader): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofMessage($messageId)->ofReader($reader));
    }
}
