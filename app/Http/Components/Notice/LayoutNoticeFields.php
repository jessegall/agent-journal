<?php

declare(strict_types=1);

namespace App\Http\Components\Notice;

use App\Http\Components\Component\Component;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Web\Creation\Exceptions\MissingFields;
use Spatie\LaravelData\Optional;

final class LayoutNoticeFields
{
    private string $key;

    private NoticeStyle $style = NoticeStyle::Neutral;

    private string|null $title = null;

    private string|null $detail = null;

    /** @var list<Component> */
    private array $children = [];

    private int|Optional $placeholders;

    public function __construct()
    {
        $this->placeholders = new Optional();
    }

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function style(NoticeStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    public function title(string|null $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function detail(string|null $detail): self
    {
        $this->detail = $detail;

        return $this;
    }

    public function children(Component ...$children): self
    {
        $this->children = array_values($children);

        return $this;
    }

    public function placeholders(int $placeholders): self
    {
        $this->placeholders = $placeholders;

        return $this;
    }

    public function asSkeleton(): self
    {
        return $this->style(NoticeStyle::Skeleton);
    }

    public function asStale(): self
    {
        return $this->style(NoticeStyle::Stale);
    }

    public function finish(): LayoutNotice
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutNotice::class, 'key');
        }

        return new LayoutNotice(
            key: $this->key,
            style: $this->style,
            text: $this->title,
            detail: $this->detail,
            children: $this->children,
            placeholders: $this->placeholders,
        );
    }
}
