<?php

declare(strict_types=1);

namespace App\Http\Components\Record;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Navigation\Enums\Icon;

/**
 * The shared recipe of a record shown as a card in a list: its icon, title and state badge on one line, the moment it
 * happened, and under them only the actions the server permits, each a registered destination the declaring reader
 * supplies. A domain hands in neutral values and permitted actions only.
 */
final class RecordCard
{
    private string|null $badgeWord = null;

    private BadgeTone $badgeTone = BadgeTone::Quiet;

    private string|null $momentLabel = null;

    private string|null $moment = null;

    /**
     * @var list<Component>
     */
    private array $actions = [];

    private function __construct(
        private readonly string $key,
        private readonly Icon $icon,
        private readonly string $title,
    ) {}

    public static function make(string $key, Icon $icon, string $title): self
    {
        return new self($key, $icon, $title);
    }

    /**
     * The state word of the record in a tone: quiet, good, warn, danger or busy.
     */
    public function withBadge(string $word, BadgeTone $tone = BadgeTone::Quiet): self
    {
        $this->badgeWord = $word;
        $this->badgeTone = $tone;

        return $this;
    }

    /**
     * When it happened, as a label and an ISO moment the browser shows in the viewer's own zone.
     */
    public function happened(string $label, string $moment): self
    {
        $this->momentLabel = $label;
        $this->moment = $moment;

        return $this;
    }

    /**
     * The actions the server permits on the record, such as Answer; one the viewer may not take is not given.
     */
    public function withActions(Component ...$actions): self
    {
        $this->actions = array_values($actions);

        return $this;
    }

    public function part(): Component
    {
        $head = [
            LayoutText::build()->key('icon')->text($this->icon->value)->style(TextStyle::Icon)->finish(),
            LayoutText::build()->key('title')->text($this->title)->finish(),
        ];

        if ($this->badgeWord !== null) {
            $head[] = LayoutText::build()
                ->asBadge()
                ->key('badge')
                ->text($this->badgeWord)
                ->tone($this->badgeTone)
                ->finish();
        }

        $parts = [LayoutBox::build()->key('head')->style(BoxStyle::Row)->children(...$head)->finish()];

        if ($this->momentLabel !== null && $this->moment !== null) {
            $parts[] = LayoutText::build()
                ->asTime()
                ->key('time')
                ->text($this->momentLabel)
                ->detail($this->moment)
                ->finish();
        }

        if ($this->actions !== []) {
            $parts[] = LayoutBox::build()
                ->key('actions')
                ->style(BoxStyle::Row)
                ->children(...$this->actions)
                ->finish();
        }

        return LayoutBox::build()->key($this->key)->style(BoxStyle::Card)->children(...$parts)->finish();
    }
}
