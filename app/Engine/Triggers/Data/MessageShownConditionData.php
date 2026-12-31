<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Choices\MessageFeatureChoices;
use App\Engine\Triggers\Choices\MessageSenderChoices;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Enums\MessageFeature;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\Enums\TriggerInputType;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Override;

/**
 * Who may have written a shown message and what it has to have, whatever its words.
 */
final class MessageShownConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'message.shown';

    /**
     * @param  Collection<int, MessageSender>  $senders  none for users and agents
     * @param  Collection<int, MessageFeature>  $features  each has to hold; none for any message
     */
    public function __construct(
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
        $texts = array_map(static fn (TriggerChipData $chip): string => $chip->text, $this->chips());

        return Option::when($texts !== [], implode(', ', $texts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        return __('core.prompts.message_shown');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        $senders = $this->senders->map(static fn (MessageSender $sender): TriggerChipData => new TriggerChipData(
            __("core.triggers.senders.{$sender->value}"),
        ));

        $features = $this->features->map(static fn (MessageFeature $feature): TriggerChipData => new TriggerChipData(
            __("core.triggers.features.{$feature->value}"),
        ));

        return [...$senders->values()->all(), ...$features->values()->all()];
    }
}
