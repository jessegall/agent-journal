<?php

declare(strict_types=1);

namespace App\Http\Components\Notice;

use App\Exceptions\LayoutRefused;
use App\Http\Components\Component\Component;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notice drawn by its style: an empty state, a refusal, a status line, a stale list, placeholder rows while a read
 * is pending, or a callout with its actions; only a callout holds parts and only placeholders count rows.
 */
#[TypeScript]
final class LayoutNotice extends Component
{
    /** @use Buildable<LayoutNoticeFields> */
    use Buildable;

    protected const string FIELDS = LayoutNoticeFields::class;

    protected const string RENDERER = 'components/Notice/LayoutNotice';

    /** @param list<Component> $children */
    public function __construct(
        string $key,
        public readonly NoticeStyle $style,
        public readonly string|null $text = null,
        public readonly string|null $detail = null,
        #[DataCollectionOf(Component::class)]
        public readonly array $children = [],
        public readonly int|Optional $placeholders = new Optional(),
    ) {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        return $this->children;
    }

    public function assertContent(string $path, bool $isInForm): void
    {
        if ($this->children !== [] && $this->style !== NoticeStyle::Callout) {
            throw LayoutRefused::childrenNotAllowed($path, self::class);
        }

        if (($this->style === NoticeStyle::Skeleton) === $this->placeholders instanceof Optional) {
            throw LayoutRefused::bindingMismatch($path, self::class);
        }
    }
}
