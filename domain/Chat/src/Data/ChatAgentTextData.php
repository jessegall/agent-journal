<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\TextBlockData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chat's agent is writing: its reply in the turn from the first block that changed on, and the line it thinks
 * about when that is what it does now.
 */
#[TypeScript]
final class ChatAgentTextData extends JournalData
{
    /**
     * @param  string  $runId
     * @param  int  $position  the place of the last words in the run, from one
     * @param  Option<string>  $thought
     * @param  int  $from  the place of the first of these blocks in the reply, from zero
     * @param  list<TextBlockData>  $blocks
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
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
     * The empty text that takes the place of what the page shows of the run.
     */
    public static function withdrawn(string $runId, int $position): self
    {
        return new self($runId, $position, new None(), 0, []);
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
            'runId' => $written->runId,
            'position' => $written->position,
            'thought' => $written->thought(),
            'from' => $from,
            'blocks' => array_slice($blocks, $from),
        ]);
    }
}
