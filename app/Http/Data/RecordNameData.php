<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands in a text for a record it names by its id: a few words, and the address of its page when it has one.
 */
#[TypeScript]
final class RecordNameData extends JournalData
{
    /**
     * @param  string  $label  such as task 12
     * @param  Option<string>  $href
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $href = new None(),
    ) {}

    /**
     * The words as Markdown: a link to the page, or the words alone for a record without one.
     */
    public function toMarkdown(): string
    {
        return $this->href
            ->map(fn (string $href): string => "[{$this->label}]({$href})")
            ->getOrElse($this->label);
    }
}
