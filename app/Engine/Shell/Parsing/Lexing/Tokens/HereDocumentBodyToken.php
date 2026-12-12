<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Data\JournalDto;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Dtos\HereDocument;
use Override;

/**
 * The body of a here document, the lines after its redirect up to its delimiter.
 */
final class HereDocumentBodyToken extends JournalDto implements Token
{
    public function __construct(
        public readonly HereDocument $hereDocument,
        public readonly SourceSpan $body,
    ) {}

    #[Override]
    public function span(): SourceSpan
    {
        return $this->body;
    }

    #[Override]
    public function isSyntax(): bool
    {
        return false;
    }
}
