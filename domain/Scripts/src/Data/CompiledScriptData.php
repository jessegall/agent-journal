<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Enums\ScriptType;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\RegisteredScope;
use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Nodes\StoreNode;
use Domain\Scripts\Scopes\MeScope;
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

        $uses = [...$storeUses, ...$blockUses];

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

    /**
     * Whether a block runs for others than the writer of the script.
     */
    public function reachesOthers(): bool
    {
        $writerOnly = new RegisteredScope(new MeScope())->name();
        $scopes = array_map(static fn (BlockNode $block): Option => $block->scope, $this->blocks);

        return array_any($scopes, static fn (Option $scope): bool => ! $scope->isSameAs(new Some($writerOnly)));
    }

    /**
     * Whether the script declares a shared store with a type, which another script could give another one.
     */
    public function declaresSharedStore(): bool
    {
        return $this->sharedStoreTypes() !== [];
    }

    /**
     * The shared stores this script and the other give another type, by the name they are kept as.
     *
     * @param  CompiledScriptData  $saved
     * @return list<string>
     */
    public function sharedStoreClashesWith(self $saved): array
    {
        $types = $this->sharedStoreTypes();
        $savedTypes = $saved->sharedStoreTypes();
        $both = array_intersect_key($types, $savedTypes);
        $named = array_keys($both);
        $clashing = array_filter($named, static fn (string $store): bool => $types[$store]->isNot($savedTypes[$store]));

        return array_values($clashing);
    }

    /**
     * The type of each shared store of the script, by the name it is kept as.
     *
     * @return array<string, ScriptType>
     */
    private function sharedStoreTypes(): array
    {
        $types = [];

        foreach ($this->stores as $store) {
            foreach ($store->startType()->filter(static fn (): bool => $store->isShared()) as $type) {
                $types[$store->name] = $type;
            }
        }

        return $types;
    }
}
