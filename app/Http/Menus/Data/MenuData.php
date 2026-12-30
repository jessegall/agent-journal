<?php

declare(strict_types=1);

namespace App\Http\Menus\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\Contracts\ActionOffer;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderActionsData;
use App\Http\Data\ReaderSettingData;
use App\Http\Menus\Actions\PageMenuActionData;
use App\Http\Menus\Exceptions\MenuRefused;
use Carbon\CarbonInterface;
use Closure;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu the server fills: its key, what it is about, its groups in order, the forms its items open, and the moment its
 * subject was written, which it shows first in the viewer's own time. The menu of a setting has its values instead.
 */
#[TypeScript]
final class MenuData extends JournalData implements ActionOffer
{
    /**
     * @param  string  $key
     * @param  string  $subject
     * @param  list<MenuGroupData>  $groups
     * @param  list<CreationFormData>  $forms
     * @param  string|Optional  $at
     * @param  string|Optional  $heading  what it is about, in full
     * @param  string|Optional  $source  where that comes from, shown below it
     * @param  ReaderSettingData|Optional  $setting  the setting whose values it offers
     * @param  list<string>|Optional  $readAgainOn  the events after which it is read again, while a part is still read
     */
    public function __construct(
        public readonly string $key,
        public readonly string $subject,
        #[DataCollectionOf(MenuGroupData::class)]
        public readonly array $groups,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
        public readonly string|Optional $at = new Optional(),
        public readonly string|Optional $heading = new Optional(),
        public readonly string|Optional $source = new Optional(),
        public readonly ReaderSettingData|Optional $setting = new Optional(),
        public readonly array|Optional $readAgainOn = new Optional(),
    ) {}

    /**
     * {@inheritDoc}
     *
     * An item that opens a form is offered when sending that form is.
     */
    #[Override]
    public function offering(Closure $isOffered): static
    {
        $forms = array_filter(
            $this->forms,
            static fn (CreationFormData $form): bool => $isOffered(PageActionData::ofForm($form)),
        );

        $refused = array_map(
            static fn (CreationFormData $form): string => $form->dialog->key,
            array_diff_key($this->forms, $forms),
        );

        return clone ($this, [
            'groups' => self::groupsOffering($this->groups, $isOffered, array_values($refused)),
            'forms' => array_values($forms),
        ]);
    }

    /**
     * The groups with only the items that are offered, without those that open a refused form.
     *
     * @param  list<MenuGroupData>  $groups
     * @param  Closure(PageActionData): bool  $isOffered
     * @param  list<string>  $refused  the keys of the refused forms
     * @return list<MenuGroupData>
     */
    private static function groupsOffering(array $groups, Closure $isOffered, array $refused): array
    {
        $offered = [];

        foreach ($groups as $group) {
            $offered[] = $group->offering(static fn (PageActionData $action): bool => $isOffered($action)
                && ! in_array($action->key->getOrElse($action->label), $refused, true));
        }

        return $offered;
    }

    /**
     * A menu about the subject with its groups and forms.
     *
     * @param  string  $key
     * @param  string  $subject
     * @param  list<MenuGroupData>  $groups
     * @param  list<CreationFormData>  $forms
     * @return self
     */
    public static function forSubject(string $key, string $subject, array $groups, array $forms = []): self
    {
        return new self($key, $subject, $groups, $forms);
    }

    /**
     * The menu of a setting of the subject, which offers its values.
     */
    public static function ofSetting(string $key, string $subject, ReaderSettingData $setting): self
    {
        return new self($key, $subject, groups: [], forms: [], setting: $setting);
    }

    /**
     * The same menu under another key and subject.
     */
    public function forTarget(string $key, string $subject): self
    {
        return clone ($this, [
            'key' => $key,
            'subject' => $subject,
        ]);
    }

    /**
     * The menu under the full text of what it is about, with where that comes from below it.
     */
    public function withHeading(string $heading, string $source): self
    {
        return clone ($this, [
            'heading' => $heading,
            'source' => $source,
        ]);
    }

    /**
     * The menu with the page's below it behind one item, above its delete, and the page's forms beside its own.
     */
    public function withPageMenu(self $page): self
    {
        $pageGroup = $page->asSubmenu(__('core.app_context.shell_menu.open_page'));

        return clone ($this, [
            'groups' => $this->groupsWith($pageGroup),
            'forms' => [...$this->forms, ...$page->forms],
        ]);
    }

    /**
     * The menu that is read again after one of the events.
     *
     * @param  list<string>  $events
     * @return self
     */
    public function withReadAgainOn(array $events): self
    {
        return clone ($this, ['readAgainOn' => $events]);
    }

    /**
     * The menu with the moment its subject was written.
     */
    public function withTime(CarbonInterface $at): self
    {
        return clone ($this, ['at' => $at->toIso8601String()]);
    }

    /**
     * Every item of the menu behind one item with this label, as a group of another menu.
     */
    private function asSubmenu(string $label): MenuGroupData
    {
        $items = array_merge(...array_column($this->groups, 'items'));

        return MenuGroupData::items($this->key, [MenuItemData::options($this->key, $label, $items)]);
    }

    /**
     * The menu with one more group, before the group of the delete, which stays last.
     */
    public function withGroup(MenuGroupData $group): self
    {
        return clone ($this, ['groups' => $this->groupsWith($group)]);
    }

    /**
     * The menu with the item as the last one of the group; a menu without that group stays as it is.
     */
    public function withItemIn(string $groupKey, MenuItemData $item): self
    {
        $groups = $this->groups;
        $index = array_find_key($groups, static fn (MenuGroupData $group): bool => $group->key === $groupKey);

        if ($index === null) {
            return $this;
        }

        $groups[$index] = $groups[$index]->withItem($item);

        return clone ($this, ['groups' => $groups]);
    }

    /**
     * The menu with the action in front of the record's leading actions, which a header draws as buttons.
     */
    public function withLeadingAction(PageActionData $action): self
    {
        $leading = $this->leadingItems();

        return $this->withLeadingItems([MenuItemData::fromPageActionData($action), ...$leading]);
    }

    /**
     * The menu with an item that opens the form, in a group of its own before the delete; two forms of one dialog are
     * refused.
     */
    public function withForm(string $label, CreationFormData $form): self
    {
        $item = MenuItemData::fromPageActionData(PageActionData::dialog($label, $form->dialog));

        return $this->withGroup(MenuGroupData::items($form->dialog->key, [$item]))->withFormKept($form);
    }

    /**
     * The menu with an item that opens the form after the record's leading actions, which a header draws as buttons.
     */
    public function withLeadingForm(string $label, CreationFormData $form): self
    {
        $item = MenuItemData::fromPageActionData(PageActionData::dialog($label, $form->dialog));

        return $this->withLeadingItems([...$this->leadingItems(), $item])->withFormKept($form);
    }

    /**
     * The leading actions of the record with only the forms they open, for its header to draw as buttons.
     */
    public function leadingActions(): ReaderActionsData
    {
        $actions = [];

        foreach ($this->leadingItems() as $item) {
            foreach ($item->action as $action) {
                if ($action instanceof PageMenuActionData) {
                    $actions[] = $action->page;
                }
            }
        }

        return ReaderActionsData::from([
            'actions' => $actions,
            'forms' => array_values(array_filter($this->forms, self::isOpenedByAny(?, $actions))),
        ]);
    }

    /**
     * The items of the record's leading actions; none for a menu without them.
     *
     * @return list<MenuItemData>
     */
    private function leadingItems(): array
    {
        foreach ($this->groups as $group) {
            if ($group->key === MenuGroupData::LEADING) {
                return $group->items;
            }
        }

        return [];
    }

    /**
     * The menu with these items as its leading actions, in front of its other groups.
     *
     * @param  list<MenuItemData>  $items
     * @return self
     */
    private function withLeadingItems(array $items): self
    {
        $leading = MenuGroupData::items(MenuGroupData::LEADING, $items);
        $others = $this->groupsBesides(MenuGroupData::LEADING);

        return clone ($this, ['groups' => [$leading, ...$others]]);
    }

    /**
     * The menu with the form kept for the item that opens it; two forms of one dialog are refused.
     */
    private function withFormKept(CreationFormData $form): self
    {
        foreach ($this->forms as $kept) {
            $isSecondForm = $kept->dialog->key === $form->dialog->key && $kept != $form;

            if ($isSecondForm) {
                throw MenuRefused::twoForms($form->dialog->key);
            }
        }

        return clone ($this, ['forms' => [...$this->forms, $form]]);
    }

    /**
     * The groups with another key.
     *
     * @param  string  $key
     * @return list<MenuGroupData>
     */
    private function groupsBesides(string $key): array
    {
        $others = [];

        foreach ($this->groups as $group) {
            if ($group->key !== $key) {
                $others[] = $group;
            }
        }

        return $others;
    }

    /**
     * The groups with one more before the group of the delete, which stays last.
     *
     * @param  MenuGroupData  $group
     * @return list<MenuGroupData>
     */
    private function groupsWith(MenuGroupData $group): array
    {
        $others = $this->groupsBesides(MenuGroupData::DELETE);

        return [...$others, $group, ...array_filter($this->groups, self::isDelete(...))];
    }

    /**
     * Whether the group is the one of the delete.
     */
    private static function isDelete(MenuGroupData $group): bool
    {
        return $group->key === MenuGroupData::DELETE;
    }

    /**
     * Whether one of the actions opens the dialog of the form.
     *
     * @param  CreationFormData  $form
     * @param  list<PageActionData>  $actions
     * @return bool
     */
    private static function isOpenedByAny(CreationFormData $form, array $actions): bool
    {
        return array_any($actions, self::opensDialog(?, $form));
    }

    /**
     * Whether the action opens the dialog of the form.
     */
    private static function opensDialog(PageActionData $action, CreationFormData $form): bool
    {
        return $action->dialog
            ->filter(static fn (DialogReferenceData $dialog): bool => $dialog->key === $form->dialog->key)
            ->isDefined();
    }
}
