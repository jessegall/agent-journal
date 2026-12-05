<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ConsoleStream;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Lines one command printed, as a block for each stream in the order they are shown, the stream they came from
 * (combined when it wrote to more than one), where the lines before them continue when there are any, and where its
 * newer lines start.
 */
#[TypeScript]
final class TerminalOutputData extends Data
{
    /**
     * @param  list<OutputBlockData>  $blocks
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        #[DataCollectionOf(OutputBlockData::class)]
        public readonly array $blocks,
        public readonly ConsoleStream $stream,
        public readonly EarlierOutputData|null $earlier,
        public readonly LaterOutputData|null $later,
    ) {}

    /**
     * Every line, the blocks one after another.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $blocks = array_map(self::linesOf(...), $this->blocks);

        return array_merge(...$blocks);
    }

    /**
     * @return list<string>
     */
    private static function linesOf(OutputBlockData $block): array
    {
        return $block->lines;
    }
}
