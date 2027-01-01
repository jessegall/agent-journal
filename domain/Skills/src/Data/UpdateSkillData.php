<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Texts\OneLine;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Optional;

/**
 * The changes to a skill; a field left out is not changed.
 */
final class UpdateSkillData extends CommandData
{
    /**
     * @param  string|Optional  $name
     * @param  string|Optional  $description
     * @param  string|Optional  $body
     * @param  bool|Optional  $isRequired
     * @param  int|Optional  $textVersion  the version of the text the changes were written on; left out by who read none
     * @param  list<array<string, mixed>>|Optional  $triggers  the whole new list of conditions
     * @param  int|Optional  $triggerVersion  the version of the list the changes were made on
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120), Regex(OneLine::PATTERN)]
        public readonly string|Optional $name = new Optional(),
        #[Present, Max(400)]
        public readonly string|Optional $description = new Optional(),
        #[Present]
        public readonly string|Optional $body = new Optional(),
        #[MapInputName('required')]
        public readonly bool|Optional $isRequired = new Optional(),
        public readonly int|Optional $textVersion = new Optional(),
        #[ChildValue]
        #[RawData('rows of conditions, checked by TriggerConditionFactory as they are saved')]
        public readonly array|Optional $triggers = new Optional(),
        #[ChildValue]
        public readonly int|Optional $triggerVersion = new Optional(),
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['triggers.*' => ['array']];
    }

    /**
     * The values, checked by their rules.
     *
     * @param  string|Optional  $name
     * @param  string|Optional  $description
     * @param  string|Optional  $body
     * @param  bool|Optional  $isRequired
     * @param  int|Optional  $textVersion
     * @param  list<array<string, mixed>>|Optional  $triggers
     * @param  int|Optional  $triggerVersion
     * @return static
     */
    public static function new(
        string|Optional $name = new Optional(),
        string|Optional $description = new Optional(),
        string|Optional $body = new Optional(),
        bool|Optional $isRequired = new Optional(),
        int|Optional $textVersion = new Optional(),
        array|Optional $triggers = new Optional(),
        int|Optional $triggerVersion = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Whether somebody wrote in the text on its page, which sends the version it started from.
     */
    public function isWritten(): bool
    {
        return ! $this->textVersion instanceof Optional;
    }
}
