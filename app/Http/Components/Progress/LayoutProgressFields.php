<?php

declare(strict_types=1);

namespace App\Http\Components\Progress;

use App\Http\Components\Progress\Enums\ProgressStyle;
use App\Web\Creation\Exceptions\MissingFields;

final class LayoutProgressFields
{
    private string $key;

    private LayoutProgressData $progress;

    private ProgressStyle $style = ProgressStyle::Meter;

    private string|null $text = null;

    private string|null $detail = null;

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function progress(LayoutProgressData $progress): self
    {
        $this->progress = $progress;

        return $this;
    }

    public function style(ProgressStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    /**
     * The words that name the count, such as 3 of 5 phases done.
     */
    public function text(string|null $text): self
    {
        $this->text = $text;

        return $this;
    }

    public function asShare(): self
    {
        return $this->style(ProgressStyle::Share);
    }

    public function asUsage(): self
    {
        return $this->style(ProgressStyle::Usage);
    }

    /**
     * The readings of an allowance in use, shown as a tip in a list row; none shows its percent in a reader.
     */
    public function tip(string|null $tip): self
    {
        $this->style = $tip === null ? ProgressStyle::Usage : ProgressStyle::UsageRow;
        $this->detail = $tip;

        return $this;
    }

    public function finish(): LayoutProgress
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutProgress::class, 'key');
        }

        if (! isset($this->progress)) {
            throw MissingFields::forType(LayoutProgress::class, 'progress');
        }

        return new LayoutProgress(
            key: $this->key,
            progress: $this->progress,
            style: $this->style,
            text: $this->text,
            detail: $this->detail,
        );
    }
}
