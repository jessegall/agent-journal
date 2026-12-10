<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A migration that creates or changes a table with a column naming an agent or an agent session: agent_id, session_id
 * or either with a prefix. Each fault is "line<TAB>table.column".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AgentColumnValidator extends ArchitectureValidator
{
    private const string MIGRATION_PATH = '#/[Dd]atabase/[Mm]igrations/[^/]+\.php$#';

    private const string AGENT_COLUMN = '/^(?:[a-z_]+_)?(?:agent|session)_id$/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'agent-columns:1';
    }

    public function paths(): array
    {
        return [
            base_path('domain'),
            base_path('app/Supervision'),
            base_path('app/Scripts'),
            base_path('app/Profiles'),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::MIGRATION_PATH, $file->path) !== 1) {
            return [];
        }

        $faults = [];
        $calls = NodeIndex::findInstanceOf($file->statements, StaticCall::class);

        foreach (array_filter($calls, self::changesTable(...)) as $call) {
            $table = $call->args[0]->value->value;

            foreach (self::columnsOf($call->args[1]->value) as $column) {
                $faults["{$table}.{$column}"] = $call->getStartLine()."\t{$table}.{$column}";
            }
        }

        return array_values($faults);
    }

    public function message(): string
    {
        return 'A table names an agent or a session; name an actor (actor_type, actor_id) or use a frame on the stack.';
    }

    private static function changesTable(StaticCall $call): bool
    {
        $isSchema = $call->class instanceof Name && $call->class->getLast() === 'Schema';
        $isChange = $call->name instanceof Identifier && in_array($call->name->toString(), ['create', 'table'], true);

        return $isSchema && $isChange && self::isTableAndClosure($call->args);
    }

    /**
     * @param  array<array-key, mixed>  $args
     */
    private static function isTableAndClosure(array $args): bool
    {
        $isNamed = isset($args[0], $args[1]) && $args[0] instanceof Arg && $args[1] instanceof Arg;

        return $isNamed && $args[0]->value instanceof String_ && $args[1]->value instanceof Closure;
    }

    /**
     * The agent columns the closure names as the first argument of a call on its table.
     *
     * @return list<string>
     */
    private static function columnsOf(Closure $closure): array
    {
        $calls = NodeIndex::findInstanceOf($closure->stmts, MethodCall::class);
        $columns = [];

        foreach ($calls as $call) {
            $isOnTable = $call->var instanceof Variable && $call->var->name === 'table';
            $first = $call->args[0] ?? null;

            if ($isOnTable && $first instanceof Arg && $first->value instanceof String_) {
                $columns[] = $first->value->value;
            }
        }

        $agent = array_filter($columns, fn (string $column) => self::regexMatch(self::AGENT_COLUMN, $column) === 1);

        return array_values(array_unique($agent));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a planted agent column and model method are found (1)', ['tests/Deprecated/Fixtures/Boundary/AgentColumns'], ['16	planted_jobs.agent_id', '16	planted_jobs.origin_session_id'])];
            }
        };
    }
}
