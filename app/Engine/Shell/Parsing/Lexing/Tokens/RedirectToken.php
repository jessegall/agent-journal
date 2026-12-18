<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Dto\HereDocument;
use App\Engine\Shell\Parsing\Enums\RedirectType;
use Override;

/**
 * A redirect operator, with the descriptor written before it and the here document it opens.
 */
final class RedirectToken extends JournalDto implements Token
{
    /**
     * @param  RedirectType  $type
     * @param  Option<int>  $descriptor
     * @param  SourceSpan  $sourceSpan
     * @param  Option<HereDocument>  $hereDocument
     */
    public function __construct(
        public readonly RedirectType $type,
        public readonly Option $descriptor,
        public readonly SourceSpan $sourceSpan,
        public readonly Option $hereDocument,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function span(): SourceSpan
    {
        return $this->sourceSpan;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSyntax(): bool
    {
        return true;
    }

    /**
     * This redirect with the here document it opens.
     */
    public function withHereDocument(HereDocument $hereDocument): self
    {
        return clone ($this, ['hereDocument' => Option::fromValue($hereDocument)]);
    }
}
