<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Nodes\StoreNode;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A saved script as it runs: its blocks, each with the scope and the trigger it runs for, and every registered word it
 * needs.
 */
final class CompiledScriptData extends JournalData
{
    /**
     * @param  list<StoreNode>  $stores
     * @param  list<BlockNode>  $blocks
     * @param  list<string>  $uses  the full name of everything registered that it needs
     */
    public function __construct(
        #[DataCollectionOf(StoreNode::class)]
        public readonly array $stores,
        #[DataCollectionOf(BlockNode::class)]
        public readonly array $blocks,
        public readonly array $uses,
    ) {}

    /**
     * The script of the text, which the bus has checked before it is saved.
     */
    public static function ofSource(string $source): self
    {
        $parsed = ScriptParser::parse($source);
        $stores = $parsed->stores();
        $blocks = $parsed->blocks();

        return new self($stores, $blocks, self::usesOf($stores, $blocks));
    }

    /**
     * The full names of everything registered the stores and the blocks need, each once.
     *
     * @param  list<StoreNode>  $stores
     * @param  list<BlockNode>  $blocks
     * @return list<string>
     */
    private static function usesOf(array $stores, array $blocks): array
    {
        $storeUses = array_map(static fn (StoreNode $store): array => $store->uses(), $stores);
        $blockUses = array_map(static fn (BlockNode $block): array => $block->uses(), $blocks);

        $uses = [
            ...$storeUses,
            ...$blockUses,
        ];

        return array_values(array_unique(array_merge(...$uses)));
    }

    /**
     * The blocks that run for the trigger, in their order.
     *
     * @param  string  $trigger
     * @return list<BlockNode>
     */
    public function blocksOf(string $trigger): array
    {
        $blocks = array_filter($this->blocks, static fn (BlockNode $block): bool => $block->trigger === $trigger);

        return array_values($blocks);
    }
}
