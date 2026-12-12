<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Lexing\Tokens;

use App\Engine\Shell\Lines\HereDocument;
use App\Engine\Shell\Lines\SourceSpan;
use Spatie\LaravelData\Dto;

/**
 * The body of a here document, the lines after its redirect up to its delimiter.
 */
final class HereDocumentBodyToken extends Dto implements Token
{
    public function __construct(
        public readonly HereDocument $hereDocument,
        public readonly SourceSpan $body,
    ) {}

    public function span(): SourceSpan
    {
        return $this->body;
    }

    public function isSyntax(): bool
    {
        return false;
    }
}
