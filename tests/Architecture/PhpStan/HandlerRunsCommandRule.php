<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A command handler or agent state never runs a command or publishes a fact by hand, however deep in its own calls:
 * from every handler's handle and every state method the call graph is walked through helpers, inherited and trait
 * bodies and the implementations of the services it is given; the answer driver is the one place that runs commands.
 *
 * @implements Rule<CollectedDataNode>
 */
final readonly class HandlerRunsCommandRule implements Rule
{
    public const string MESSAGE = '%s reaches %s through %s: yield the child command, or yield new AfterCommit($fact)'
        .' for a fact with no row.';

    /**
     * The bus itself, which runs the commands a handler yields and stages the facts its models raise; the walk never
     * enters it, so only a call a handler's own code makes on the bus is refused.
     */
    private const string BUS = 'App\\Bus\\';

    /**
     * @param  list<string>  $rootNamespaces  the namespaces whose handlers and states the walk starts from
     */
    public function __construct(private array $rootNamespaces = ['App\\', 'Domain\\']) {}

    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->isOnlyFilesAnalysis()) {
            return [];
        }

        $graph = HandlerCallGraph::of(
            $node->get(HandlerCallCollector::class),
            $node->get(HandlerClassCollector::class),
            self::BUS,
        );
        $errors = [];

        foreach ($graph->roots() as $root) {
            if (! $this->isProductionRoot($root)) {
                continue;
            }

            foreach ($graph->refusedReachedFrom($root) as $reach) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf(self::MESSAGE, $root, $reach->call, implode(' -> ', $reach->chain)),
                )
                    ->file($reach->file)
                    ->line($reach->line)
                    ->identifier('journal.handlerRunsCommand')
                    ->build();
            }
        }

        return $errors;
    }

    private function isProductionRoot(string $root): bool
    {
        foreach ($this->rootNamespaces as $namespace) {
            if (str_starts_with($root, $namespace)) {
                return true;
            }
        }

        return false;
    }
}
