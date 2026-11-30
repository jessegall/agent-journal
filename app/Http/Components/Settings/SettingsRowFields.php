<?php

declare(strict_types=1);

namespace App\Http\Components\Settings;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Exceptions\MissingFields;
use Closure;

final class SettingsRowFields
{
    private string $key;

    private string $label;

    private string|null $help = null;

    /** @var Component|(Closure(string, string): Component) */
    private Component|Closure $control;

    private bool $isBlock = false;

    private bool $isChanged = false;

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function help(string|null $help): self
    {
        $this->help = $help;

        return $this;
    }

    public function control(Component $control): self
    {
        $this->control = $control;

        return $this;
    }

    public function field(LayoutFieldData $field, FieldStyle $style = FieldStyle::Text): self
    {
        $this->control = static fn (string $key, string $label): Component => LayoutField::build()
            ->key($key)
            ->label($label)
            ->field($field)
            ->style($style)
            ->finish();

        return $this;
    }

    public function value(string $value): self
    {
        $this->control = static fn (string $key): Component => LayoutText::build()
            ->key($key)
            ->text($value)
            ->finish();

        return $this;
    }

    public function code(string $code): self
    {
        $this->control = static fn (string $key): Component => LayoutText::build()
            ->key($key)
            ->text($code)
            ->style(TextStyle::Code)
            ->finish();

        return $this->isBlock(true);
    }

    /** @param list<string> $chips */
    public function chips(array $chips): self
    {
        $this->control = static function (string $key) use ($chips): Component {
            $parts = [];

            foreach ($chips as $index => $chip) {
                $parts[] = LayoutText::build()->key("chip-{$index}")->text($chip)->style(TextStyle::Chip)->finish();
            }

            return LayoutBox::build()->key($key)->style(BoxStyle::Row)->children(...$parts)->finish();
        };

        return $this->isBlock(true);
    }

    public function isBlock(bool $isBlock): self
    {
        $this->isBlock = $isBlock;

        return $this;
    }

    public function isChanged(bool $isChanged): self
    {
        $this->isChanged = $isChanged;

        return $this;
    }

    public function finish(): SettingsRow
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(SettingsRow::class, 'key');
        }

        if (! isset($this->label)) {
            throw MissingFields::forType(SettingsRow::class, 'label');
        }

        if (! isset($this->control)) {
            throw MissingFields::forType(SettingsRow::class, 'control');
        }

        $control = $this->control instanceof Closure ? ($this->control)($this->key, $this->label) : $this->control;

        return new SettingsRow(
            key: $this->key,
            label: $this->label,
            help: $this->help,
            control: $control,
            isBlock: $this->isBlock,
            isChanged: $this->isChanged,
        );
    }
}
