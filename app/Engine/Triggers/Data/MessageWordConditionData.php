<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Triggers\Attributes\ShortPhrases;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Choices\MessageFeatureChoices;
use App\Engine\Triggers\Choices\MessageSenderChoices;
use App\Engine\Triggers\Enums\MessageFeature;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\Enums\TriggerInputType;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * The words or short phrases of which a shown message has to hold one, and who may have written it.
 */
final class MessageWordConditionData extends TriggerConditionData
{
    public const string KEY = 'message.word';

    /**
     * The most words one condition holds.
     */
    public const int MOST_WORDS = 64;

    /**
     * @param  list<string>  $words
     * @param  Collection<int, MessageSender>  $senders  none for users and agents
     * @param  Collection<int, MessageFeature>  $features  each has to hold; none for any message
     */
    public function __construct(
        #[Required, ShortPhrases, Max(self::MOST_WORDS)]
        #[TriggerInput('core.triggers.fields.words', TriggerInputType::Words, hasPlurals: true, isList: true)]
        public readonly array $words,
        #[TriggerInput(
            'core.triggers.fields.from',
            TriggerInputType::Choice,
            choices: new Some(MessageSenderChoices::class),
            isList: true,
        )]
        public readonly Collection $senders = new Collection(),
        #[TriggerInput(
            'core.triggers.fields.features',
            TriggerInputType::Choice,
            choices: new Some(MessageFeatureChoices::class),
            isList: true,
        )]
        public readonly Collection $features = new Collection(),
    ) {
        parent::__construct(self::KEY);
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, list<Enum>>
     */
    public static function rules(): array
    {
        return [
            'senders.*' => [Rule::enum(MessageSender::class)],
            'features.*' => [Rule::enum(MessageFeature::class)],
        ];
    }

    /**
     * Whether a message of the sender counts.
     */
    public function takes(MessageSender $sender): bool
    {
        if ($this->senders->isEmpty()) {
            return $sender->isOneOf(MessageSender::User, MessageSender::Agent);
        }

        return $this->senders->contains($sender);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new Some(implode(', ', $this->words));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        $words = array_map(static fn (string $word): TriggerChipData => new TriggerChipData($word), $this->words);

        $senders = $this->senders
            ->map(static fn (MessageSender $sender): TriggerChipData => new TriggerChipData(
                __("core.triggers.senders.{$sender->value}"),
            ))
            ->values()
            ->all();

        $features = $this->features
            ->map(static fn (MessageFeature $feature): TriggerChipData => new TriggerChipData(
                __("core.triggers.features.{$feature->value}"),
            ))
            ->values()
            ->all();

        return [...$words, ...$senders, ...$features];
    }
}
