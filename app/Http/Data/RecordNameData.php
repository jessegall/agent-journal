<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands in a text for a record it names by its id: a few words, and the address of its page when it has one.
 */
#[TypeScript]
final class RecordNameData extends JournalData
{
    /**
     * The signs that would make something else of the words of a link.
     */
    private const string MARKDOWN_SIGNS = '\\`*_[]<';

    /**
     * @param  string  $label  such as task 12
     * @param  Option<string>  $href
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $href = new None(),
    ) {}

    /**
     * The words with the address of the page they open.
     */
    public static function linked(string $label, string $href): self
    {
        return new self($label, new Some($href));
    }

    /**
     * The type and the number of the record, with its page when it has one.
     */
    public static function numbered(RootModel $record, int $number): self
    {
        $type = RecordReference::of($record)->type;
        $isProcess = $record instanceof Process;
        $label = $isProcess ? __('core.process.number', ['number' => $number]) : "{$type} {$number}";

        if ($record instanceof AddressedRecord) {
            return self::linked($label, $record->address());
        }

        return new self($label);
    }

    /**
     * The words as Markdown: a link to the page, or the words alone for a record without one.
     */
    public function toMarkdown(): string
    {
        $label = addcslashes($this->label, self::MARKDOWN_SIGNS);

        return $this->href
            ->map(static fn (string $href): string => "[{$label}]({$href})")
            ->getOrElse($this->label);
    }
}
