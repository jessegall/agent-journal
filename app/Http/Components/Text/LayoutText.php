<?php

declare(strict_types=1);

namespace App\Http\Components\Text;

use App\Exceptions\LayoutRefused;
use App\Http\Components\Component\Component;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line of escaped text drawn by its style, such as a heading, a muted line, a time or a badge; a time keeps its
 * moment in the detail, and only a badge takes a tone.
 */
#[TypeScript]
final class LayoutText extends Component
{
    /** @use Buildable<LayoutTextFields> */
    use Buildable;

    protected const string FIELDS = LayoutTextFields::class;

    protected const string RENDERER = 'components/Text/LayoutText';

    public function __construct(
        string $key,
        public readonly TextStyle $style,
        public readonly string|null $text = null,
        public readonly string|null $detail = null,
        public readonly BadgeTone|Optional $tone = new Optional(),
    ) {
        parent::__construct($key);
    }

    public function assertContent(string $path, bool $isInForm): void
    {
        if (($this->style === TextStyle::Badge) === $this->tone instanceof Optional) {
            throw LayoutRefused::toneNotAllowed($path);
        }
    }
}
