<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\Data\CreationFieldData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * A field, a choice of one or a choice of more, with the error of its last value.
 */
final class MenuFieldData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'field';
    }

    /**
     * @param  CreationFieldData  $field
     * @param  Option<string>  $error
     */
    public function __construct(
        public readonly CreationFieldData $field,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $error,
    ) {}

    /**
     * The field with the error of its last value, if any.
     *
     * @param  CreationFieldData  $field
     * @param  Option<string>  $error
     * @return self
     */
    public static function of(CreationFieldData $field, Option $error): self
    {
        return new self($field, $error);
    }
}
