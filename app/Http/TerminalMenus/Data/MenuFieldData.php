<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\CreationFieldData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;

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
