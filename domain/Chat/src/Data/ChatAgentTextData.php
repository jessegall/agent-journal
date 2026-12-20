<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\TextBlockData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chat's agent is writing: the line it thinks about, or its reply from the first block that changed on.
 */
#[TypeScript]
final class ChatAgentTextData extends JournalData
{
    /**
     * @param  int  $number  the number of the text within its turn
     * @param  int  $position  the place of the last words in the text, from one
     * @param  Option<string>  $thought
     * @param  int  $from  the place of the first of these blocks in the reply, from zero
     * @param  list<TextBlockData>  $blocks
     */
    public function __construct(
        public readonly int $number,
        public readonly int $position,
        public readonly Option $thought,
        public readonly int $from,
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $blocks,
    ) {}

    /**
     * The whole text as far as it is written.
     */
    public static function fromWrittenText(WrittenTextData $written): self
    {
        return self::after($written, []);
    }

    /**
     * What changed in the text since the page showed these blocks.
     *
     * @param  WrittenTextData  $written
     * @param  list<TextBlockData>  $shown
     * @return self
     */
    public static function after(WrittenTextData $written, array $shown): self
    {
        $blocks = $written->blocks();
        $from = 0;

        while (isset($shown[$from], $blocks[$from]) && $shown[$from]->toArray() === $blocks[$from]->toArray()) {
            $from++;
        }

        return self::from([
            'number' => $written->number,
            'position' => $written->position,
            'thought' => $written->thought(),
            'from' => $from,
            'blocks' => array_slice($blocks, $from),
        ]);
    }
}
