<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Enums\ScriptType;
use Domain\Scripts\Keywords\ForEachKeyword;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\ScriptNode;
use Generator;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * FOR EACH, which runs its statements once for each item of a list, under the name it gives the item, at most a hundred
 * rounds.
 */
final class ForEachNode extends ScriptNode
{
    /**
     * The most rounds a loop runs; the items after them are left out.
     */
    public const int ROUND_LIMIT = 100;

    /**
     * @param  string  $name
     * @param  OperandNode  $list
     * @param  list<ScriptNode>  $children
     * @param  int  $line
     */
    public function __construct(
        public readonly string $name,
        public readonly OperandNode $list,
        #[DataCollectionOf(ScriptNode::class)]
        public readonly array $children,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(ForEachKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->name);
    }

    #[Override]
    public function withFullNames(Closure $expandName): self
    {
        $children = array_map(
            static fn (ScriptNode $child): ScriptNode => $child->withFullNames($expandName),
            $this->children,
        );

        return new self($this->name, $this->list, $children, $this->line);
    }

    #[Override]
    public function uses(): array
    {
        $statementUses = array_map(static fn (ScriptNode $statement): array => $statement->uses(), $this->children);
        $childUses = array_merge(...$statementUses);

        return [$this->type, ...$childUses];
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $items = $run->itemsOf($this->list->valueIn($run));

        foreach (array_slice($items, 0, self::ROUND_LIMIT) as $item) {
            yield from $run->runBlock($this->children, [$this->name => $item]);
        }
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->list->validateWith($validation);

        foreach ($this->list->typeIn($validation) as $type) {
            if ($type->isNot(ScriptType::List)) {
                $validation->refuse($this->line, __('scripts.nodes.for_each_node.takes_list', [
                    'type' => $type->label(),
                ]));
            }
        }

        $validation->validateNewName($this->keyword(), $this->name, $this->line);

        $itemType = $this->list->itemTypeIn($validation);

        $validation->validateBlock($this->children, [$this->name => $itemType]);
    }
}
