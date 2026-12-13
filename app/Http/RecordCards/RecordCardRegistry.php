<?php

declare(strict_types=1);

namespace App\Http\RecordCards;

use App\Engine\Domains\RootModel;
use App\Http\Pages\Contracts\RecordCard;
use App\Http\RecordCards\Exceptions\RecordCardRefused;

/**
 * The card of each model, filled once while the journal boots; it holds class names only.
 */
final class RecordCardRegistry
{
    /**
     * @var array<class-string<RootModel>, class-string<RecordCard>>
     */
    private array $cards = [];

    /**
     * Adds the card of a model, refusing a second one for the same model.
     *
     * @param  class-string<RecordCard>  $card
     * @return void
     *
     * @throws RecordCardRefused
     */
    public function add(string $card): void
    {
        $recordClass = $card::recordClass();
        $registered = $this->cards[$recordClass] ?? null;

        if ($registered !== null) {
            throw RecordCardRefused::alreadyRegistered($recordClass, $registered, $card);
        }

        $this->cards[$recordClass] = $card;
    }

    /**
     * The card of each model, by the model's class.
     *
     * @return array<class-string<RootModel>, class-string<RecordCard>>
     */
    public function all(): array
    {
        return $this->cards;
    }

    /**
     * Whether records of the class have a card.
     *
     * @param  class-string  $recordClass
     * @return bool
     */
    public function hasCard(string $recordClass): bool
    {
        return array_key_exists($recordClass, $this->cards);
    }

    /**
     * The record types that have a card now, by the names records are referred to by.
     *
     * @return list<string>
     */
    public function cardedTypes(): array
    {
        $recordClasses = array_keys($this->cards);

        return array_map(self::typeOf(...), $recordClasses);
    }

    /**
     * The event groups that change what any card shows, each once.
     *
     * @return list<class-string>
     */
    public function eventGroups(): array
    {
        $groups = [];

        foreach ($this->cards as $card) {
            $groups = [
                ...$groups,
                ...$card::invalidatedBy(),
            ];
        }

        $uniqueGroups = array_unique($groups);

        return array_values($uniqueGroups);
    }

    /**
     * The name records of the class are referred to by.
     *
     * @param  class-string<RootModel>  $recordClass
     * @return string
     */
    private static function typeOf(string $recordClass): string
    {
        return new $recordClass()->getMorphClass();
    }
}
