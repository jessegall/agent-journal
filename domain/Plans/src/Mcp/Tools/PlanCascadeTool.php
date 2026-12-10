<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Actors\Contracts\ActorTypeRegistry;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Bus\Contracts\RequestKey;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Exceptions\ToolArgumentInvalid;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\Concerns\ParsesAssignmentArguments;
use App\Mcp\Tools\JournalWriteTool;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ObjectType;
use PhpOption\Option;

/**
 * Summarizes a plan or phase cascade and links to its complete receipted outcomes.
 *
 * @deprecated
 */
abstract class PlanCascadeTool extends JournalWriteTool
{
    use ParsesAssignmentArguments;

    private const array ROOT_TYPES = [
        'plans.plan',
        'plans.phase',
    ];

    /**
     * Takes the request key the cascade's commands run under.
     */
    public function __construct(private readonly RequestKey $key, protected readonly ActorTypeRegistry $actorTypes) {}

    /**
     * The schema of the root argument: a plan or a phase, by type and id.
     */
    final protected function rootSchema(JsonSchema $schema): ObjectType
    {
        return $schema->object([
            'type' => $schema->string()->enum(self::ROOT_TYPES)->required(),
            'id' => $this->recordIdArgument($schema),
        ])->withoutAdditionalProperties()->required();
    }

    /**
     * The plan or phase the root argument names, whose tasks the tool changes.
     */
    final protected function root(ToolArgumentSet $arguments): RecordIdentity
    {
        $root = $arguments->object('root', ['type', 'id']);

        $type = $root->text('type');

        if (! $this->hasSupportedRootType($type)) {
            throw ToolArgumentInvalid::for('root.type', 'plans.plan or plans.phase');
        }

        return new RecordIdentity($type, $root->ulid('id'));
    }

    /**
     * @param  Option<AssignmentResult>  $replied
     */
    final protected function present(Option $replied): ToolResult
    {
        $assignmentResult = $replied->get();

        return ToolResult::succeeded([
            'changed' => $assignmentResult->count(AssignmentOutcomeType::Changed),
            'unchanged' => $assignmentResult->count(AssignmentOutcomeType::Unchanged),
            'skipped_finished' => $assignmentResult->count(AssignmentOutcomeType::SkippedFinished),
        ], [new NextAction('operations_read', ['request_key' => $this->key->requireFor(static::class)])]);
    }

    private function hasSupportedRootType(string $type): bool
    {
        return in_array($type, self::ROOT_TYPES, true);
    }
}
