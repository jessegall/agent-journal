<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use App\Engine\Scripting\ScriptNode;
use App\Engine\Scripting\StoreDeclaration;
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
     * The id of the script the store keeps its value for; empty for a store every script that names it shares.
     */
    abstract public function scriptIdFor(string $scriptId): string;

    /**
     * Whether every script that names the store shares its value.
     */
    public function isShared(): bool
    {
        return $this->scriptIdFor('script') === '';
    }

    /**
     * The type of the store's first value, which every value it gets keeps.
     *
     * @return Option<ScriptType>
     */
    public function startType(): Option
    {
        return ScriptType::ofValue($this->startValue());
    }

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

        $type = $this->start->typeIn($validation);

        $declaration = new StoreDeclaration($this->keyword(), $this->name, $this->nameInScript(), $type, $this->line);

        $validation->defineStore($declaration);
    }
}
