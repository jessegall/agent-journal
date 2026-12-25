<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What is new on a page of a book since its reader saw it last: a few words on it, and which blocks of the text those are.
 */
#[TypeScript]
final class BookPageNewsData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<int>  $blocks  the positions of the new blocks; none for a page the reader never saw
     * @param  int  $partCount  how many pieces of the text those blocks make
     */
    public function __construct(
        public readonly string $label,
        public readonly array $blocks = [],
        public readonly int $partCount = 0,
    ) {}

    /**
     * The news of a page the reader never saw.
     */
    public static function ofNewPage(): self
    {
        return self::from(['label' => __('books.news.new')]);
    }

    /**
     * The news of a page whose text changed, with the blocks that were not in it before.
     *
     * @param  list<int>  $blocks
     * @return self
     */
    public static function ofChange(array $blocks): self
    {
        $partCount = 0;

        foreach ($blocks as $at => $block) {
            if ($at === 0 || $blocks[$at - 1] !== $block - 1) {
                $partCount++;
            }
        }

        return self::from([
            'label' => $partCount === 0 ? __('books.news.updated') : trans_choice('books.news.parts', $partCount),
            'blocks' => $blocks,
            'partCount' => $partCount,
        ]);
    }
}
