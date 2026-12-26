<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Casts\OptionCast;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Lines\Casts\SourceSpanCast;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * The text a command of a shell line gets from the line itself.
 */
final class HereDocument extends JournalDto
{
    /**
     * @param  string  $delimiter
     * @param  bool  $isQuoted
     * @param  bool  $stripsTabs
     * @param  SourceSpan  $body
     * @param  Option<Argument>  $bodyArgument  the body read as an argument, for an unquoted here document
     */
    public function __construct(
        public readonly string $delimiter,
        public readonly bool $isQuoted,
        public readonly bool $stripsTabs,
        #[WithCast(SourceSpanCast::class)]
        public readonly SourceSpan $body,
        #[WithCast(OptionCast::class, Argument::class)]
        public readonly Option $bodyArgument,
    ) {}
}
