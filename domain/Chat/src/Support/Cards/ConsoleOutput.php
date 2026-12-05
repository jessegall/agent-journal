<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Data\EarlierOutputData;
use Domain\Chat\Data\LaterOutputData;
use Domain\Chat\Data\OutputBlockData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * Lines of a run's streams as plain text, a block for each stream, with terminal controls removed, where the lines before
 * them continue when there are any, and where its newer lines start.
 */
final readonly class ConsoleOutput implements DockElement
{
    public const int LINE_LIMIT = 100;

    public const int LINE_CHARACTER_LIMIT = 500;

    /**
     * The wire's types of the blocks and the two places, as the generated value types have them.
     */
    public const string BLOCKS_TYPE = "{stream: 'stdout' | 'stderr' | 'merged'; lines: string[]; "
        .'isLastLineOpen: boolean}[]';

    public const string EARLIER_TYPE = "{runId: string; segmentId: string; streams: ('stdout' | 'stderr' | 'merged')[]; "
        .'before: number} | null';

    public const string LATER_TYPE = "{runId: string; segmentId: string; starts: {stream: 'stdout' | 'stderr' | 'merged'; "
        .'byte: number}[]} | null';

    private const string TERMINAL_CONTROLS = '/\e\[[0-?]*[ -\/]*[@-~]|\e\][^\a]*\a|[\x00-\x08\x0b-\x1f\x7f]/';

    public string $key;

    public ConsoleStream $stream;

    /**
     * @var list<OutputBlockData>
     */
    public array $blocks;

    public EarlierOutputData|null $earlier;

    public LaterOutputData|null $later;

    public function __construct(
        string $key,
        TerminalOutputData $printed,
        public DockDestination|null $open = null,
    ) {
        ElementKey::assertGiven($key, ElementType::ConsoleOutput);

        if (count($printed->lines()) > self::LINE_LIMIT) {
            throw DockCardInvalid::tooMuchText($key, self::LINE_LIMIT);
        }

        $this->key = $key;
        $this->stream = $printed->stream;
        $this->blocks = array_map(self::plainBlock(...), $printed->blocks);
        $this->earlier = $printed->earlier;
        $this->later = $printed->later;
    }

    private static function plainBlock(OutputBlockData $block): OutputBlockData
    {
        $lines = array_map(self::plain(...), $block->lines);

        return new OutputBlockData($block->stream, $lines, $block->isLastLineOpen);
    }

    private static function plain(string $line): string
    {
        return mb_substr((string) preg_replace(self::TERMINAL_CONTROLS, '', $line), 0, self::LINE_CHARACTER_LIMIT);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::ConsoleOutput;
    }

    public function children(): array
    {
        return [];
    }
}
