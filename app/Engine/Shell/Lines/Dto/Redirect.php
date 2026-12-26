<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Casts\OptionCast;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Lines\Casts\SourceSpanCast;
use App\Engine\Shell\Lines\Enums\RedirectType;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * One redirect of a shell line: what it redirects, and from or to where.
 */
final class Redirect extends JournalDto
{
    /**
     * @param  RedirectType  $type
     * @param  Option<int>  $descriptor
     * @param  Argument  $target
     * @param  SourceSpan  $span
     * @param  Option<HereDocument>  $hereDocument
     */
    public function __construct(
        public readonly RedirectType $type,
        public readonly Option $descriptor,
        public readonly Argument $target,
        #[WithCast(SourceSpanCast::class)]
        public readonly SourceSpan $span,
        #[WithCast(OptionCast::class, HereDocument::class)]
        public readonly Option $hereDocument,
    ) {}

    /**
     * The redirect from or to another target.
     */
    public function withTarget(Argument $target): self
    {
        return clone ($this, ['target' => $target]);
    }
}
