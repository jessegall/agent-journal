<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Enums\TriggerInputType;
use Illuminate\Support\Arr;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * The endings of which a written file has to have one, each with or without its dot, in any capitals.
 */
final class BeforeFileWriteConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'file.before';

    /**
     * The most endings one condition names.
     */
    public const int MOST_ENDINGS = 16;

    /**
     * @param  list<string>  $endings  such as .vue, sql or .test.ts
     */
    public function __construct(
        #[Required, Max(self::MOST_ENDINGS)]
        #[TriggerInput(
            'core.triggers.fields.endings',
            TriggerInputType::Words,
            isCode: true,
            isDotted: true,
            isList: true,
        )]
        public readonly array $endings,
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
        return [
            'endings.*' => [
                'string',
                'max:80',
                'regex:/\A\.?[^\/\\\\\s*?.\p{Cc}\p{Zl}\p{Zp}][^\/\\\\\s*?\p{Cc}\p{Zl}\p{Zp}]*\z/u',
            ],
        ];
    }

    /**
     * The endings as they are compared: each in small letters with its dot, each once.
     *
     * @return list<string>
     */
    public function dotted(): array
    {
        return array_values(array_unique(array_map(self::withDot(...), $this->endings)));
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new Some(implode(', ', $this->dotted()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        $endings = Arr::join($this->dotted(), ', ', __('core.prompts.or'));

        return __('core.prompts.before_file', ['endings' => $endings]);
    }

    /**
     * The ending in small letters after one dot.
     */
    private static function withDot(string $ending): string
    {
        return '.'.ltrim(mb_strtolower($ending), '.');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        return array_map(static fn (string $ending): TriggerChipData => new TriggerChipData($ending, true), $this->dotted());
    }
}
