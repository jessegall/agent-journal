<?php

declare(strict_types=1);

namespace App\Http\Menus\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Exceptions\MenuRefused;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu the server fills: its key, what it is about, its groups in order, the forms its items open, and the moment its
 * subject was written, which it shows first in the viewer's own time.
 */
#[TypeScript]
final class MenuData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $subject
     * @param  list<MenuGroupData>  $groups
     * @param  list<CreationFormData>  $forms
     * @param  string|Optional  $at
     */
    public function __construct(
        public readonly string $key,
        public readonly string $subject,
        #[DataCollectionOf(MenuGroupData::class)]
        public readonly array $groups,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
        public readonly string|Optional $at = new Optional(),
    ) {}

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
     * The menu with the moment its subject was written.
     */
    public function withTime(CarbonInterface $at): self
    {
        return clone ($this, ['at' => $at->toIso8601String()]);
    }

    /**
     * Every item of the menu behind one item with this label, as a group of another menu.
     */
    public function asSubmenu(string $label): MenuGroupData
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
     * The menu with a group in front of every other.
     */
    public function withFirstGroup(MenuGroupData $group): self
    {
        return clone ($this, ['groups' => [$group, ...$this->groups]]);
    }

    /**
     * The menu with the action in front of the record's leading actions, which a header draws as buttons.
     */
    public function withLeadingAction(PageActionData $action): self
    {
        $leading = array_find($this->groups, static fn (MenuGroupData $group): bool => $group->key === MenuGroupData::LEADING);

        if ($leading === null) {
            return $this->withFirstGroup(MenuGroupData::ofActions(MenuGroupData::LEADING, [$action]));
        }

        $others = array_filter($this->groups, static fn (MenuGroupData $group): bool => $group !== $leading);
        $item = MenuItemData::fromPageActionData($action);
        $group = MenuGroupData::items(MenuGroupData::LEADING, [$item, ...$leading->items]);

        return clone ($this, ['groups' => [$group, ...array_values($others)]]);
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
        $leading = array_find($this->groups, static fn (MenuGroupData $group): bool => $group->key === MenuGroupData::LEADING);
        $item = MenuItemData::fromPageActionData(PageActionData::dialog($label, $form->dialog));

        if ($leading === null) {
            return $this->withFirstGroup(MenuGroupData::items(MenuGroupData::LEADING, [$item]))->withFormKept($form);
        }

        $group = MenuGroupData::items(MenuGroupData::LEADING, [...$leading->items, $item]);
        $groups = array_map(static fn (MenuGroupData $kept): MenuGroupData => $kept === $leading ? $group : $kept, $this->groups);

        $menu = clone ($this, ['groups' => $groups]);

        return $menu->withFormKept($form);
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
     * The groups with one more before the group of the delete, which stays last.
     *
     * @param  MenuGroupData  $group
     * @return list<MenuGroupData>
     */
    private function groupsWith(MenuGroupData $group): array
    {
        $others = array_filter($this->groups, static fn (MenuGroupData $kept): bool => $kept->key !== MenuGroupData::DELETE);
        $delete = array_filter($this->groups, static fn (MenuGroupData $kept): bool => $kept->key === MenuGroupData::DELETE);

        return [...array_values($others), $group, ...array_values($delete)];
    }
}
