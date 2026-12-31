<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Dto;

use App\Engine\Triggers\Enums\MessageFeature;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\SpokenWords;
use Illuminate\Support\Collection;

/**
 * What a shown message says to the actor it was shown to.
 */
final class MessageFacts extends TriggerFacts
{
    /**
     * @param  string  $actorId
     * @param  SpokenWords  $words  the words that were shown
     * @param  MessageSender  $sender  who wrote them
     * @param  list<MessageFeature>  $features  what the message has besides its words
     */
    public function __construct(
        string $actorId,
        public readonly SpokenWords $words,
        public readonly MessageSender $sender,
        public readonly array $features = [],
    ) {
        parent::__construct($actorId);
    }

    /**
     * Whether the message has all the features.
     *
     * @param  Collection<int, MessageFeature>  $asked
     * @return bool
     */
    public function hasAllOf(Collection $asked): bool
    {
        return $asked->every(fn (MessageFeature $feature): bool => in_array($feature, $this->features, true));
    }

    /**
     * Whether the message holds one of the words or phrases, whole.
     *
     * @param  list<string>  $phrases
     * @return bool
     */
    public function hasOneOf(array $phrases): bool
    {
        return array_any($phrases, fn (string $phrase): bool => $this->words->hold(SpokenWords::of($phrase)));
    }
}
