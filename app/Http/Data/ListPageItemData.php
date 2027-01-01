<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Enums\IconStatus;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One item of a list page: its key, its label, the line under it, the address it opens, its icon, the state it shows,
 * such as busy or done, whether its record offers actions in a context menu, the actions drawn on the item itself, and
 * a bar of how much of something it uses, such as an agent's context.
 */
#[TypeScript]
class ListPageItemData extends JournalData implements Contextual
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Option<string>  $lineType  what the record is, before its line; none for a line that stands alone
     * @param  Icon|ExtensionIcon  $icon
     * @param  Option<IconStatus>  $iconStatus
     * @param  Option<string>  $iconStatusLabel
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  list<PageActionData>  $actions
     * @param  Option<string>  $href
     * @param  bool  $isUnread
     * @param  Option<string>  $section  the key of the section it stands in; none on a page that is one list
     * @param  Option<string>  $ownerGroup  the key of the group it stands in; none on a page without groups
     * @param  Option<string>  $sharedWith  the words on who finds it as well; none for one that is not shared
     * @param  Option<string>  $image  the address of a picture in the place of its icon
     * @param  Option<DriverMarkData>  $driverMark  the mark of a driver in the place of its icon
     * @param  Option<string>  $detail  short words at the end of the line of its name
     * @param  Option<string>  $tag  short words beside its name, such as that a newer version came
     * @param  Option<PageActionData>  $openAction  the action run when the item is opened, before its address is visited; none for one that opens without it
     * @param  bool|Optional  $isNaming  whether another name is being made for it
     * @param  Option<ListFactsData>  $facts  what stands on its second line in the place of the line; none for one with a line
     * @param  Option<CarbonImmutable>  $lineSince  since when the line holds, which the page writes before it
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Option $line,
        public readonly Icon|ExtensionIcon $icon,
        public readonly Option $iconStatus = new None(),
        public readonly Option $iconStatusLabel = new None(),
        public readonly Option $contextMenu = new None(),
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions = [],
        public readonly Option $href = new None(),
        public readonly bool $isUnread = false,
        public readonly Option $lineType = new None(),
        public readonly Option $section = new None(),
        public readonly Option $ownerGroup = new None(),
        public readonly Option $sharedWith = new None(),
        public readonly Option $image = new None(),
        public readonly Option $driverMark = new None(),
        public readonly Option $detail = new None(),
        public readonly Option $tag = new None(),
        public readonly Option $openAction = new None(),
        public readonly bool|Optional $isNaming = new Optional(),
        public readonly Option $facts = new None(),
        #[LiteralTypeScriptType('string | null')]
        public readonly Option $lineSince = new None(),
    ) {}

    /**
     * An item with its key, label, icon and address, and no line yet.
     */
    public static function of(string $key, string $label, Icon|ExtensionIcon $icon, string $href): static
    {
        return static::from([
            'key' => $key,
            'label' => $label,
            'href' => $href,
            'icon' => $icon,
        ]);
    }

    /**
     * An item with its key, label and icon, opening the page of the route for its key, and no line yet.
     */
    public static function atRoute(string $key, string $label, Icon|ExtensionIcon $icon, string $route): static
    {
        $href = route($route, $key);

        return static::of($key, $label, $icon, $href);
    }

    /**
     * A text as an item that opens at the route, with the line under its title, or that it is still a draft.
     */
    public static function ofWrittenText(
        WrittenText $text,
        Icon|ExtensionIcon $icon,
        string $route,
        string $line,
    ): static {
        $item = static::atRoute($text->id, $text->shownTitle(), $icon, $route);

        if ($text->isDraft()) {
            return $item->withLine(__('core.editor.draft_line'));
        }

        return $item->withLine($line);
    }

    /**
     * The item opening its record beside the list as it is now, with its filter, search and page.
     */
    public function besideList(string $listState): static
    {
        $hrefBesideList = $this->href->map(static fn (string $href): string => "{$href}?{$listState}");

        if (Option::fromValue($listState)->isEmpty()) {
            return $this;
        }

        return clone ($this, ['href' => $hrefBesideList]);
    }

    /**
     * The item with what its record is under its label, and where that is when it is known.
     *
     * @param  string  $type
     * @param  Option<string>  $location
     * @return static
     */
    public function withTypedLine(string $type, Option $location): static
    {
        return clone ($this, [
            'lineType' => new Some($type),
            'line' => $location,
        ]);
    }

    /**
     * The item in one of the sections of its page.
     */
    public function inSection(BackedEnum $section): static
    {
        return $this->withSection((string) $section->value);
    }

    /**
     * The item opening the address; none for one that opens nothing.
     *
     * @param  Option<string>  $href
     * @return static
     */
    public function openingAt(Option $href): static
    {
        return clone ($this, ['href' => $href]);
    }

    /**
     * The item in the section with the key.
     */
    public function withSection(string $key): static
    {
        return clone ($this, ['section' => new Some($key)]);
    }

    /**
     * The item in one of the groups by owner of its page.
     */
    public function inOwnerGroup(ListGroupData $group): static
    {
        return clone ($this, [
            'section' => $group->section,
            'ownerGroup' => new Some($group->key),
        ]);
    }

    /**
     * The item with whose it is before its line.
     */
    public function namingOwner(string $name): static
    {
        $line = $this->line->map(static fn (string $line): string => "{$name} · {$line}")->getOrElse($name);

        return $this->withLine($line);
    }

    /**
     * The item with the words on who finds it as well.
     */
    public function withSharing(string $words): static
    {
        return clone ($this, ['sharedWith' => new Some($words)]);
    }

    /**
     * The item with a line under its label.
     */
    public function withLine(string $line): static
    {
        return clone ($this, ['line' => new Some($line)]);
    }

    /**
     * The item with since when its line holds.
     */
    public function withLineSince(CarbonImmutable $moment): static
    {
        return clone ($this, ['lineSince' => new Some($moment)]);
    }

    /**
     * The item with another icon, such as a project's own when it came from GitHub.
     */
    public function withIcon(Icon|ExtensionIcon $icon): static
    {
        return clone ($this, ['icon' => $icon]);
    }

    /**
     * The item with a picture in the place of its icon, such as the icon of a service.
     *
     * @param  Option<string>  $image
     * @return static
     */
    public function withImage(Option $image): static
    {
        return clone ($this, ['image' => $image]);
    }

    /**
     * The item with the mark of a driver in the place of its icon.
     */
    public function withDriverMark(DriverMarkData $mark): static
    {
        return clone ($this, ['driverMark' => new Some($mark)]);
    }

    /**
     * The item with short words at the end of the line of its name.
     */
    public function withDetail(string $words): static
    {
        return clone ($this, ['detail' => new Some($words)]);
    }

    /**
     * The item with short words beside its name.
     */
    public function withTag(string $words): static
    {
        return clone ($this, ['tag' => new Some($words)]);
    }

    /**
     * The item with whether another name is being made for it.
     */
    public function naming(bool $isNaming): static
    {
        return clone ($this, ['isNaming' => $isNaming]);
    }

    /**
     * The item as one the viewer has not read, its name in bold.
     */
    public function asUnread(): static
    {
        return clone ($this, ['isUnread' => true]);
    }

    /**
     * The item with its icon showing the record's state, and the word for it.
     */
    public function withIconStatus(IconStatus $iconStatus, string $label): static
    {
        return clone ($this, [
            'iconStatus' => new Some($iconStatus),
            'iconStatusLabel' => new Some($label),
        ]);
    }

    /**
     * The item with the actions shown on it, such as a restore.
     *
     * @param  list<PageActionData>  $actions
     * @return static
     */
    public function withActions(array $actions): static
    {
        return clone ($this, ['actions' => $actions]);
    }

    /**
     * The item with facts on its second line.
     */
    public function withFacts(ListFactsData $facts): static
    {
        return clone ($this, ['facts' => new Some($facts)]);
    }

    /**
     * The item with the mark of its menu.
     */
    public function withContextMenu(MenuReferenceData $menu): static
    {
        return clone ($this, ['contextMenu' => new Some($menu)]);
    }

    /**
     * The item that runs the action when it is opened, such as marking a notification read.
     */
    public function withOpenAction(PageActionData $action): static
    {
        return clone ($this, ['openAction' => new Some($action)]);
    }
}
