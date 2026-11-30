<?php

declare(strict_types=1);

namespace App\Http\Components\Box;

use App\Exceptions\LayoutRefused;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Component\Component;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A box of parts drawn by its style: a stack, a row, a card, a page's head, list or body, the settings parts, or a
 * split of a list beside its reader, which alone carries the split's widths.
 */
#[TypeScript]
final class LayoutBox extends Component
{
    /** @use Buildable<LayoutBoxFields> */
    use Buildable;

    protected const string FIELDS = LayoutBoxFields::class;

    protected const string RENDERER = 'components/Box/LayoutBox';

    /** @param list<Component> $children */
    public function __construct(
        string $key,
        public readonly BoxStyle $style,
        #[DataCollectionOf(Component::class)]
        public readonly array $children = [],
        public readonly LayoutSplitData|Optional $split = new Optional(),
    ) {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        return $this->children;
    }

    public function assertContent(string $path, bool $isInForm): void
    {
        if ($this->style === BoxStyle::Divider && $this->children !== []) {
            throw LayoutRefused::childrenNotAllowed($path, self::class);
        }

        if (! $this->split instanceof Optional && $this->style !== BoxStyle::Split) {
            throw LayoutRefused::bindingMismatch($path, self::class);
        }
    }
}
