<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Regex;
use App\Engine\Texts\OneLine;
use App\Engine\Triggers\Enums\TriggerInputType;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Contracts\NamesMoment;
use Spatie\LaravelData\Attributes\Validation\Max;
use Override;

/**
 * The command that is held back: a program, its first operands and a flag with its value.
 */
final class BeforeCommandConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'command.before';

    /**
     * The most operands one condition names.
     */
    public const int MOST_ARGUMENTS = 16;

    /**
     * @param  string  $program
     * @param  list<string>  $arguments  leading operands, with * matching one operand
     * @param  Option<string>  $option  a flag the command has to have
     * @param  Option<string>  $value  the value of that flag
     */
    public function __construct(
        #[Max(80), Regex(OneLine::PATTERN)]
        #[TriggerInput('core.triggers.fields.program', TriggerInputType::Text, isCode: true, isExample: true)]
        public readonly string $program,
        #[Max(self::MOST_ARGUMENTS)]
        #[TriggerInput(
            'core.triggers.fields.arguments',
            TriggerInputType::Tokens,
            isCode: true,
            isExample: true,
            isList: true,
        )]
        public readonly array $arguments = [],
        #[Max(80), Regex(OneLine::PATTERN)]
        #[TriggerInput('core.triggers.fields.option', TriggerInputType::Text, isCode: true, isExample: true)]
        public readonly Option $option = new None(),
        #[Max(80), Regex(OneLine::PATTERN)]
        #[TriggerInput('core.triggers.fields.value', TriggerInputType::Text, isCode: true, isExample: true)]
        public readonly Option $value = new None(),
    ) {
        parent::__construct(self::KEY);
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['arguments.*' => ['string', 'filled', 'max:80', 'regex:'.OneLine::PATTERN]];
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new Some($this->written());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        return __('core.prompts.before_command', ['command' => $this->written()]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        return [new TriggerChipData($this->written(), true)];
    }

    /**
     * The program with its arguments, option and value, as one line.
     */
    private function written(): string
    {
        $words = [$this->program, ...$this->arguments];

        foreach ([$this->option, $this->value] as $given) {
            foreach ($given as $word) {
                $words[] = $word;
            }
        }

        return implode(' ', $words);
    }
}
