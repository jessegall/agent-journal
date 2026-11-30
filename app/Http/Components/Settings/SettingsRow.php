<?php

declare(strict_types=1);

namespace App\Http\Components\Settings;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Buildable;

/**
 * One setting of a group: its label and help, a changed flag, and either one form field or a read-only value; a block
 * row puts its value below the label, for chips, code and long paths that wrap.
 */
final readonly class SettingsRow
{
    /** @use Buildable<SettingsRowFields> */
    use Buildable;

    protected const string FIELDS = SettingsRowFields::class;

    public function __construct(
        private string $key,
        private string $label,
        private string|null $help,
        private Component $control,
        private bool $isBlock = false,
        private bool $isChanged = false,
    ) {}

    public function inBlock(): self
    {
        return clone ($this, ['isBlock' => true]);
    }

    public function changed(): self
    {
        return clone ($this, ['isChanged' => true]);
    }

    public function part(): Component
    {
        $parts = [LayoutText::build()->key('title')->text($this->label)->finish()];

        if ($this->help !== null) {
            $parts[] = LayoutText::build()
                ->key('hint')
                ->text($this->help)
                ->style(TextStyle::Muted)
                ->finish();
        }

        $parts[] = $this->control;

        if ($this->isChanged) {
            $parts[] = LayoutText::build()->asBadge()->key('changed')->text('Not the default')->finish();
        }

        return LayoutBox::build()
            ->key("row-{$this->key}")
            ->style($this->isBlock ? BoxStyle::SettingBlock : BoxStyle::Setting)
            ->children(...$parts)
            ->finish();
    }
}
