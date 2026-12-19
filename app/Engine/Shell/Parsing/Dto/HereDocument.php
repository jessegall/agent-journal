<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;

/**
 * A here document a redirect opens: its delimiter, how it is read and, once read, its body.
 */
final class HereDocument extends JournalDto
{
    /**
     * @param  string  $delimiter
     * @param  bool  $isQuoted
     * @param  bool  $stripsTabs
     * @param  Option<SourceSpan>  $body
     * @param  Option<Argument>  $bodyArgument  the body read as an argument, for an unquoted here document
     */
    public function __construct(
        public readonly string $delimiter,
        public readonly bool $isQuoted,
        public readonly bool $stripsTabs,
        public readonly Option $body,
        public readonly Option $bodyArgument,
    ) {}

    /**
     * This here document with the body read for it.
     *
     * @param  SourceSpan  $body
     * @param  Option<Argument>  $bodyArgument
     * @return self
     */
    public function withBody(SourceSpan $body, Option $bodyArgument): self
    {
        return clone ($this, [
            'body' => Option::fromValue($body),
            'bodyArgument' => $bodyArgument,
        ]);
    }
}
