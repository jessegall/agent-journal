<?php

declare(strict_types=1);

namespace App\Http\Components\Settings;

use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Heading\HeadedPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Buildable;

/**
 * One group of settings: a heading, its help, its rows and, where the declaration permits it, a switch beside the
 * heading and a Reset form, each carrying the revision the group was read at, so a group changed meanwhile is refused
 * instead of overwritten. Editable rows share one form that sends a change to the group's registered save as it is made.
 */
final readonly class SettingsGroup
{
    /** @use Buildable<SettingsGroupFields> */
    use Buildable;

    protected const string FIELDS = SettingsGroupFields::class;

    /**
     * @param  list<SettingsRow>  $rows
     */
    public function __construct(
        private string $key,
        private string $title,
        private string|null $help,
        private array $rows,
        private LayoutFormData|null $save,
        private LayoutFormData|null $reset,
        private Component|null $switch,
        private bool $isLeading = false,
    ) {}

    public static function page(self ...$groups): LayoutTree
    {
        return HeadedPage::of(
            'settings',
            [LayoutText::build()->key('title')->text('Settings')->style(TextStyle::Heading)->finish()],
            LayoutBox::build()
                ->key('settings-page')
                ->style(BoxStyle::SettingsPage)
                ->children(...array_map(fn (self $group) => $group->part(), $groups))
                ->finish(),
        );
    }

    /**
     * The first group of a reader, which stands right under the reader's title: its own title names the region for a
     * screen reader and is not drawn.
     */
    public function leading(): self
    {
        return clone ($this, ['isLeading' => true]);
    }

    public function withRows(SettingsRow ...$rows): self
    {
        return clone ($this, ['rows' => array_values($rows)]);
    }

    /**
     * The registered save the group's editable rows are sent to.
     */
    public function savingTo(LayoutFormData $save): self
    {
        return clone ($this, ['save' => $save]);
    }

    /**
     * The Reset the viewer may use: a form whose fixed values hold the revision the group was read at. When the
     * form carries an undo, an authorized restore checked against the revision after the reset, a toast offers it.
     */
    public function resettableBy(LayoutFormData $reset): self
    {
        return clone ($this, ['reset' => $reset]);
    }

    /**
     * The switch beside the heading that turns the whole group on or off: one field sent to its form when flipped.
     */
    public function switchedBy(LayoutFormData $form, LayoutFieldData $field): self
    {
        $toggle = LayoutField::build()
            ->key($field->name)
            ->label($this->title)
            ->field($field)
            ->style(FieldStyle::Toggle)
            ->finish();

        return clone ($this, ['switch' => LayoutForm::build()
            ->key('switch')
            ->form($form)
            ->style(FormStyle::Live)
            ->children($toggle)
            ->finish()]);
    }

    public function part(): Component
    {
        $parts = [LayoutText::build()
            ->key('title')
            ->text($this->title)
            ->style($this->isLeading ? TextStyle::Spoken : TextStyle::Heading)
            ->finish()];

        if ($this->help !== null) {
            $parts[] = LayoutText::build()
                ->key('help')
                ->text($this->help)
                ->style(TextStyle::Muted)
                ->finish();
        }

        if ($this->reset instanceof LayoutFormData) {
            $parts[] = LayoutForm::build()
                ->key('reset')
                ->form($this->reset)
                ->style(FormStyle::Inline)
                ->children(
                    LayoutAction::build()
                        ->key('reset-send')
                        ->label('Reset')
                        ->action(LayoutActionData::build()->submits(true)->finish())
                        ->finish(),
                )
                ->finish();
        }

        if ($this->switch instanceof Component) {
            $parts[] = $this->switch;
        }

        if ($this->rows !== []) {
            $rows = array_map(fn (SettingsRow $row) => $row->part(), $this->rows);

            $parts[] = LayoutBox::build()
                ->key('rows')
                ->style(BoxStyle::SettingsGroup)
                ->children(...$this->editable($rows))
                ->finish();
        }

        return LayoutBox::build()
            ->key($this->key)
            ->style(BoxStyle::Settings)
            ->children(...$parts)
            ->finish();
    }

    /**
     * @param  list<Component>  $rows
     * @return list<Component>
     */
    private function editable(array $rows): array
    {
        if (! $this->save instanceof LayoutFormData) {
            return $rows;
        }

        return [LayoutForm::build()
            ->key('form')
            ->form($this->save)
            ->style(FormStyle::Live)
            ->children(...$rows)
            ->finish()];
    }
}
