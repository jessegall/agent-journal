<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of the contents beside a page: a chapter that folds its pages open, or a page or a list of its own when it
 * has an address.
 */
#[TypeScript]
final class ReadingChapterData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<ReadingLinkData>  $pages
     * @param  Option<string>  $href
     * @param  Option<int>  $count  how much it holds, where the contents count
     * @param  bool  $isOpen  whether it is open before the reader opens it
     * @param  Option<ReadingMark>  $mark  of a chapter that is a page itself
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ReadingLinkData::class)]
        public readonly array $pages = [],
        public readonly Option $href = new None(),
        public readonly Option $count = new None(),
        public readonly bool $isOpen = false,
        public readonly Option $mark = new None(),
    ) {}

    /**
     * The chapter with how many pages it holds; one that is a page itself as it is.
     */
    public function counted(): self
    {
        if ($this->pages === []) {
            return $this;
        }

        return clone ($this, ['count' => new Some(count($this->pages))]);
    }
}
