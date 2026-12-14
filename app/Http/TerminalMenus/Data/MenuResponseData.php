<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Sections\MenuButtonData;
use App\Http\TerminalMenus\Sections\MenuFieldData;
use App\Http\TerminalMenus\Sections\MenuHeaderData;
use App\Http\TerminalMenus\Sections\MenuKeysData;
use App\Http\TerminalMenus\Sections\MenuListData;
use App\Http\TerminalMenus\Sections\MenuNoticeData;
use App\Http\TerminalMenus\Sections\MenuProgressData;
use App\Http\TerminalMenus\Sections\MenuTabsData;
use App\Http\TerminalMenus\Sections\MenuTextData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * A terminal screen as the shell gets it: its key, its title, its sections top to bottom, where it is read again, and the
 * values it was made with, which the shell sends back with a choice.
 */
final class MenuResponseData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $title
     * @param  list<MenuButtonData|MenuFieldData|MenuHeaderData|MenuKeysData|MenuListData|MenuNoticeData|MenuProgressData|MenuTabsData|MenuTextData>  $sections
     * @param  Option<string>  $refreshAddress
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly array $sections,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $refreshAddress,
        public readonly array $values,
    ) {}

    /**
     * The screen of the key with its title, its sections, where it is read again and the values it was made with.
     *
     * @param  string  $key
     * @param  string  $title
     * @param  list<MenuButtonData|MenuFieldData|MenuHeaderData|MenuKeysData|MenuListData|MenuNoticeData|MenuProgressData|MenuTabsData|MenuTextData>  $sections
     * @param  Option<string>  $refreshAddress
     * @param  array<string, string>  $values
     * @return self
     */
    public static function of(string $key, string $title, array $sections, Option $refreshAddress, array $values): self
    {
        return new self($key, $title, $sections, $refreshAddress, $values);
    }
}
