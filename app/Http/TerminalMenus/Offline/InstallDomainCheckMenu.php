<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Engine\Attributes\KeyedByName;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * Says where the domain points when that is not this server, with the record to make, and offers to check again or to
 * go on anyway, as for a server behind a proxy.
 */
#[TerminalKey('install-domain-check')]
#[Pregenerated('installer/menus/install-domain-check.json')]
final class InstallDomainCheckMenu extends ValueChoiceMenu
{
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_domain_check_menu';
    }

    #[Override]
    protected function field(): string
    {
        return 'domain_answer';
    }

    #[Override]
    #[KeyedByName('the key of the choice')]
    protected function choiceValues(): array
    {
        return [
            'again' => 'again',
            'anyway' => 'anyway',
        ];
    }

    #[Override]
    protected function choiceOf(string $key, string $value): TerminalMenuItemData
    {
        if ($key === 'again') {
            return $this->item($key)->onSelect(MenuAction::setValue($this->field(), $value));
        }

        return parent::choiceOf($key, $value);
    }

    #[Override]
    protected function sections(): array
    {
        [$header, $list, $keys] = parent::sections();

        return [$header, Menu::lead(['{state.domain_check}', '{state.domain_record}']), $list, $keys];
    }

    #[Override]
    protected function listOf(array $choices): MenuListData
    {
        return Menu::listWithLinesBelow('domain_answer', $choices);
    }
}
