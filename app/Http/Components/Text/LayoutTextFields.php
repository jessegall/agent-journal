<?php

declare(strict_types=1);

namespace App\Http\Components\Text;

use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Web\Creation\Exceptions\MissingFields;
use Spatie\LaravelData\Optional;

final class LayoutTextFields
{
    private string $key;

    private TextStyle $style = TextStyle::Plain;

    private string|null $text = null;

    private string|null $detail = null;

    private BadgeTone|Optional $tone;

    public function __construct()
    {
        $this->tone = new Optional();
    }

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function style(TextStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    public function text(string|null $text): self
    {
        $this->text = $text;

        return $this;
    }

    public function detail(string|null $detail): self
    {
        $this->detail = $detail;

        return $this;
    }

    public function tone(BadgeTone $tone): self
    {
        $this->tone = $tone;

        return $this;
    }

    /**
     * A time: its words in the text and its moment in the detail.
     */
    public function asTime(): self
    {
        return $this->style(TextStyle::Time);
    }

    /**
     * A badge, quiet until it is given another tone.
     */
    public function asBadge(): self
    {
        return $this->style(TextStyle::Badge)->tone(BadgeTone::Quiet);
    }

    public function finish(): LayoutText
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutText::class, 'key');
        }

        return new LayoutText(
            key: $this->key,
            style: $this->style,
            text: $this->text,
            detail: $this->detail,
            tone: $this->tone,
        );
    }
}
