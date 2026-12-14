<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * A store a script keeps a value in between its runs: its name, the other name the script calls it AS, and its first
 * value, which gives its type.
 */
abstract class StoreNode extends ScriptNode
{
    /**
     * @param  string  $name  the name the value is kept as
     * @param  Option<string>  $alias  the name the script calls it, when it has AS
     * @param  OperandNode  $start
     * @param  int  $line
     */
    final public function __construct(
        public readonly string $name,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $alias,
        public readonly OperandNode $start,
        public readonly int $line,
    ) {}

    /**
     * The stored values with the alias as an Option, as a stored store without AS holds null.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        return [
            ...$properties,
            'alias' => Option::fromValue($properties['alias'] ?? null),
        ];
    }

    /**
     * The id of the actor the store keeps its value for when the script runs for the actor; empty for a store of the
     * script alone.
     */
    abstract public function actorIdFor(Actor $actor): string;

    /**
     * The name the script calls the store: its alias, or else its name.
     */
    public function nameInScript(): string
    {
        return $this->alias->getOrElse($this->name);
    }

    /**
     * The value the store has before anything set it.
     */
    public function startValue(): mixed
    {
        if ($this->start instanceof LiteralNode) {
            return $this->start->value;
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function summary(): string
    {
        return $this->nameInScript();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ScriptRun $run): iterable
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        if (! $this->start instanceof LiteralNode) {
            $validation->refuse($this->line, __('scripts.nodes.store_node.takes_value'));
        }

        $validation->defineStore($this->nameInScript(), $this->start->typeIn($validation));
    }
}
