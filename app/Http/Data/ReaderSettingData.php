<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\Contracts\ActionOffer;
use App\Http\Enums\ReaderMark;
use Closure;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting of a record drawn as a dropdown, such as an agent's model, or as a switch; choosing a value saves it at
 * once.
 */
#[TypeScript]
final class ReaderSettingData extends JournalData implements ActionOffer
{
    /**
     * @param  string  $title
     * @param  list<ReaderChoiceData>  $choices
     * @param  Option<ReaderMark>  $mark  how the value is drawn beside it; none for one that is only words
     * @param  bool  $isSwitch  whether it is on or off, the choice that turns it on first
     * @param  Option<string>  $lockedBy  why it cannot be changed here; none for one that can
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderChoiceData::class)]
        public readonly array $choices,
        public readonly Option $mark,
        public readonly bool $isSwitch = false,
        public readonly Option $lockedBy = new None(),
    ) {}

    /**
     * A setting that is on or off, drawn as a switch.
     *
     * @param  string  $title
     * @param  list<ReaderChoiceData>  $choices  the one that turns it on first
     * @return self
     */
    public static function switchOf(string $title, array $choices): self
    {
        return self::from([
            'title' => $title,
            'choices' => $choices,
            'isSwitch' => true,
        ]);
    }

    /**
     * The settings that have a value to choose.
     *
     * @param  list<self>  $settings
     * @return list<self>
     */
    public static function withChoices(array $settings): array
    {
        $chosen = array_filter($settings, static fn (self $setting): bool => $setting->choices !== []);

        return array_values($chosen);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offering(Closure $isOffered): static
    {
        $choices = array_filter(
            $this->choices,
            static fn (ReaderChoiceData $choice): bool => $isOffered($choice->action),
        );

        return clone ($this, ['choices' => array_values($choices)]);
    }
}
