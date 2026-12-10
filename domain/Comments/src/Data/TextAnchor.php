<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use App\Deprecated\Support\Text\Data\Section;
use App\Deprecated\Support\Text\Dtos\TextVersion;
use Domain\Comments\Enums\TextAnchorType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A checked, saved place in one version of a text, every field its type needs present: a section with its lines, a
 * span of lines, or a quote with its zero-based UTF-8 byte offsets within those lines, the end exclusive. A field the
 * type does not use is null.
 *
 * @deprecated
 */
#[TypeScript]
final class TextAnchor extends Data
{
    public function __construct(
        #[ExternalId('the anchored text')]
        public readonly string $versionId,
        public readonly string $versionLabel,
        public readonly TextAnchorType $type,
        public readonly int|null $sectionNumber,
        public readonly int $firstLine,
        public readonly int $lastLine,
        public readonly string|null $quote = null,
        public readonly int|null $startOffset = null,
        public readonly int|null $endOffset = null,
    ) {}

    /**
     * An anchor rebuilt from the parts it was stored with.
     */
    public static function restored(
        string $versionId,
        string $versionLabel,
        TextAnchorType $type,
        int|null $sectionNumber,
        int $firstLine,
        int $lastLine,
        string|null $quote = null,
        int|null $startOffset = null,
        int|null $endOffset = null,
    ): self {
        return new self(
            $versionId,
            $versionLabel,
            $type,
            $sectionNumber,
            $firstLine,
            $lastLine,
            $quote,
            $startOffset,
            $endOffset,
        );
    }

    public static function section(TextVersion $version, Section $section): self
    {
        return new self(
            $version->version,
            $version->label,
            TextAnchorType::Section,
            $section->number,
            $section->firstLine,
            $section->lastLine,
        );
    }

    public static function lines(TextVersion $version, int $firstLine, int $lastLine): self
    {
        return new self($version->version, $version->label, TextAnchorType::Lines, null, $firstLine, $lastLine);
    }

    public static function quote(
        TextVersion $version,
        int $firstLine,
        int $lastLine,
        string $quote,
        int $startOffset,
        int $endOffset,
    ): self {
        return new self(
            $version->version,
            $version->label,
            TextAnchorType::Quote,
            null,
            $firstLine,
            $lastLine,
            $quote,
            $startOffset,
            $endOffset,
        );
    }

    /**
     * Where the anchor points, as a user reads it: its version and lines, and its quote when it has one.
     */
    public function description(): string
    {
        $location = "on version {$this->versionLabel}, lines {$this->firstLine}-{$this->lastLine}";

        if (! $this->hasQuote()) {
            return $location;
        }

        return "{$location}: \"{$this->quote}\"";
    }

    private function hasQuote(): bool
    {
        return $this->quote !== '';
    }
}
