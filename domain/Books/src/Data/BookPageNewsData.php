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
     * @param  int  $sectionCount  how many pieces of the text those blocks make
     */
    public function __construct(
        public readonly string $label,
        public readonly array $blocks,
        public readonly int $sectionCount = 0,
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
        $sectionCount = 0;

        foreach ($blocks as $at => $block) {
            if ($at === 0 || $blocks[$at - 1] !== $block - 1) {
                $sectionCount++;
            }
        }

        return self::from([
            'label' => trans_choice('books.news.parts', $sectionCount),
            'blocks' => $blocks,
            'sectionCount' => $sectionCount,
        ]);
    }
}
