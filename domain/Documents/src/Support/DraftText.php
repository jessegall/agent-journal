<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Support\MarkdownText;
use Domain\Documents\Exceptions\DraftDetailsInvalid;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;

/**
 * The whole text of a draft: its title, abstract and checked body.
 *
 * @deprecated
 */
final readonly class DraftText
{
    public function __construct(public string $title, public string $abstract, public MarkdownText $body) {}

    public static function of(DocumentDraft $draft): self
    {
        return new self($draft->title, $draft->abstract, MarkdownText::workingBody($draft->body));
    }

    public function withBody(MarkdownText $body): self
    {
        return clone ($this, ['body' => $body]);
    }

    public function withSectionReplaced(string $numberOrHeading, string $body): self
    {
        return $this->withBody($this->body->withNamedSectionReplaced($numberOrHeading, $body));
    }

    /**
     * @throws DraftDetailsInvalid when the title or the abstract is empty, runs over lines or is too long
     */
    public function withDetails(string $title, string $abstract): self
    {
        $checkedTitle = self::checkedDetail('title', $title, Document::TITLE_CHARACTER_LIMIT);
        $checkedAbstract = self::checkedDetail('abstract', $abstract, Document::ABSTRACT_CHARACTER_LIMIT);

        return new self($checkedTitle, $checkedAbstract, $this->body);
    }

    /**
     * The detail trimmed, refused when it is empty, more than one line or longer than its limit.
     */
    private static function checkedDetail(string $field, string $detail, int $characterLimit): string
    {
        $trimmed = trim($detail);
        $isOneLine = $trimmed !== '' && ! str_contains($trimmed, "\n");

        if (self::hasInvalidExcerpt($isOneLine, $trimmed, $characterLimit)) {
            throw DraftDetailsInvalid::for($field, $characterLimit);
        }

        return $trimmed;
    }

    private static function hasInvalidExcerpt(bool $isOneLine, string $trimmed, int $characterLimit): bool
    {
        return ! $isOneLine || mb_strlen($trimmed) > $characterLimit;
    }
}
