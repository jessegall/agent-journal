<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * A terminal screen as the shell gets it: its key, its title, its sections top to bottom, where it is read again, the
 * values it was made with, which the shell sends back with a choice, what each key does on it, and what it says while a
 * choice waits for the next screen.
 */
final class MenuResponseData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $title
     * @param  list<MenuSection>  $sections
     * @param  Option<string>  $refreshAddress
     * @param  array<string, string>  $values
     * @param  list<MenuKeyData>  $bindings  what each key does, the first for a key counting
     * @param  string  $waitingText
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly array $sections,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $refreshAddress,
        public readonly array $values,
        #[DataCollectionOf(MenuKeyData::class)]
        public readonly array $bindings,
        public readonly string $waitingText,
    ) {}

    /**
     * The screen of the key with its title, its sections, where it is read again, the values it was made with and what
     * each key does on it.
     *
     * @param  string  $key
     * @param  string  $title
     * @param  list<MenuSection>  $sections
     * @param  Option<string>  $refreshAddress
     * @param  array<string, string>  $values
     * @param  list<MenuKeyData>  $bindings
     * @return self
     */
    public static function of(
        string $key,
        string $title,
        array $sections,
        Option $refreshAddress,
        array $values,
        array $bindings,
    ): self {
        return new self(
            $key,
            $title,
            $sections,
            $refreshAddress,
            $values,
            $bindings,
            __('core.terminal_menus.waiting_text'),
        );
    }
}
