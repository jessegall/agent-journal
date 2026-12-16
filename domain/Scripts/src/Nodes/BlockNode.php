<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Scripting\ScriptNode;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * The statements a script runs when a trigger happens for an actor of a scope.
 */
final class BlockNode extends JournalData
{
    /**
     * @param  Option<string>  $scope  the full name of the scope; none when the block names none, so it runs for nobody
     * @param  string  $trigger  the full name of the trigger, such as Journal.Agents.Hooks.StopRequested
     * @param  string  $valuesName  the name the block gives its trigger's values, with AS
     * @param  list<ScriptNode>  $children
     * @param  int  $line
     */
    public function __construct(
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $scope,
        public readonly string $trigger,
        public readonly string $valuesName,
        #[DataCollectionOf(ScriptNode::class)]
        public readonly array $children,
        public readonly int $line,
    ) {}

    /**
     * The stored values with the scope as an Option, as a stored block without a scope holds null.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        return [
            ...$properties,
            'scope' => Option::fromValue($properties['scope']),
        ];
    }

    /**
     * The statements that run for the trigger in the scope, from the line the block begins on.
     *
     * @param  Option<string>  $scope
     * @param  string  $trigger
     * @param  string  $valuesName
     * @param  list<ScriptNode>  $children
     * @param  int  $line
     * @return self
     */
    public static function of(Option $scope, string $trigger, string $valuesName, array $children, int $line): self
    {
        return new self($scope, $trigger, $valuesName, $children, $line);
    }

    /**
     * The registered names and words the block needs: its scope, its trigger and those of its statements.
     *
     * @return list<string>
     */
    public function uses(): array
    {
        $statementUses = array_map(static fn (ScriptNode $statement): array => $statement->uses(), $this->children);

        $childUses = array_merge(...$statementUses);

        return array_values([...$this->scope, $this->trigger, ...$childUses]);
    }
}
