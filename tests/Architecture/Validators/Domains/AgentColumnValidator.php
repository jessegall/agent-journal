<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A migration that creates or changes a table with a column naming an agent or an agent session: agent_id, session_id
 * or either with a prefix. Each fault is "line<TAB>table.column".
 *
 * @extends CodeValidator<string>
 */
final readonly class AgentColumnValidator extends CodeValidator
{
    /**
     * The migration path.
     */
    private const string MIGRATION_PATH = '#/[Dd]atabase/[Mm]igrations/[^/]+\.php$#';

    /**
     * The agent column.
     */
    private const string AGENT_COLUMN = '/^(?:[a-z_]+_)?(?:agent|session)_id$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'agent-columns:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::MIGRATION_PATH, $file->path) !== 1) {
            return [];
        }

        $faults = [];
        $calls = NodeIndex::findInstanceOf($file->statements, StaticCall::class);

        foreach ($calls as $call) {
            foreach (self::tableChangeOf($call) as [$table, $change]) {
                foreach (self::columnsOf($change) as $column) {
                    $faults["{$table}.{$column}"] = $call->getStartLine()."\t{$table}.{$column}";
                }
            }
        }

        return array_values($faults);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A table names an agent or a session; name an actor (actor_type, actor_id) or use a frame on the stack.';
    }

    /**
     * The table a Schema call creates or changes and the closure that does it; none for any other call.
     *
     * @param  StaticCall  $call
     * @return Option<array{string, Closure}>
     */
    private static function tableChangeOf(StaticCall $call): Option
    {
        $isSchema = $call->class instanceof Name && $call->class->getLast() === 'Schema';
        $isChange = $call->name instanceof Identifier && in_array($call->name->toString(), ['create', 'table'], true);
        $table = $call->args[0] ?? null;
        $change = $call->args[1] ?? null;

        if (! $isSchema || ! $isChange || ! $table instanceof Arg || ! $change instanceof Arg) {
            return None::create();
        }

        $isNamed = $table->value instanceof String_ && $change->value instanceof Closure;

        if ($isNamed) {
            return new Some([$table->value->value, $change->value]);
        }

        return None::create();
    }

    /**
     * The agent columns the closure names as the first argument of a call on its table.
     *
     * @param  Closure  $closure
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
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a planted agent column is found', ['tests/Fixtures/Boundary/AgentColumns'], [
                        '16	planted_jobs.agent_id',
                        '16	planted_jobs.origin_session_id',
                    ]),
                ];
            }
        };
    }
}
