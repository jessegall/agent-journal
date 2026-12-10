<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\TestCase;
use Tests\Architecture\Validators\Domains\AgentColumnValidator;
use Tests\Architecture\Validators\Models\AgentModelMethodValidator;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;

/**
 * A domain record names actors, never agents: a holder is a Core assignment to an actor and an agent's work is a frame
 * on its stack, so no domain table has an agent or session column and no domain model takes a stack target or agent
 * context. Only Core's Agents and Hooks tables name them.
 */
final class DomainActorColumnsTest extends TestCase
{
    private const string DOMAIN_TABLE_ADVICE = 'A domain table names an agent or an agent session; name an actor (actor_type, actor_id) or use a frame on the stack.';

    private const string CORE_TABLE_ADVICE = 'A Core table above Agents and Hooks names an agent or a session; name an actor.';

    private const string MODEL_ADVICE = 'A domain model names an agent stack or request; it should name an actor or a state instead.';

    /**
     * The columns still being removed, each with the work that removes it. The list only shrinks: a new entry fails
     * review, and a removed column must leave the list.
     */
    private const array BEING_REMOVED = [];

    /**
     * The model methods still being removed, each with the work that removes it; the list only shrinks.
     */
    private const array METHODS_BEING_REMOVED = [];

    public function test_no_domain_table_names_an_agent_or_a_session(): void
    {
        $columns = self::columnsAt(['domain']);

        sort($columns);
        $expected = array_keys(self::BEING_REMOVED);
        sort($expected);

        $this->assertSame(
            $expected,
            $columns,
            self::DOMAIN_TABLE_ADVICE,
        );
    }

    /**
     * Core's areas above Agents and Hooks name actors in their tables too: name actors, never agents.
     */
    public function test_no_core_table_above_agents_and_hooks_names_an_agent_or_a_session(): void
    {
        $areas = ['app/Supervision', 'app/Scripts', 'app/Profiles'];
        $columns = self::columnsAt($areas);

        $this->assertNoResults($columns, self::CORE_TABLE_ADVICE);
    }

    public function test_no_domain_model_takes_or_returns_a_stack_target_or_agent_context(): void
    {
        $methods = self::methodsAt(self::domainModelFolders());

        $this->assertSame(
            array_keys(self::METHODS_BEING_REMOVED),
            $methods,
            self::MODEL_ADVICE,
        );
    }

    public function test_a_planted_agent_column_and_model_method_are_found(): void
    {
        $actual = self::columnsAt(['tests/Deprecated/Fixtures/Boundary/AgentColumns']);
        $this->assertSame(
            ['planted_jobs.agent_id', 'planted_jobs.origin_session_id'],
            $actual,
        );
        $modelMethodsIn = self::methodsAt(['tests/Deprecated/Fixtures/Boundary/AgentColumns']);
        $this->assertSame(
            ['PlantedJob::startFor()', 'PlantedJob::worker()'],
            $modelMethodsIn,
        );
    }

    /**
     * Every domain Models folder, from the project.
     *
     * @return list<string>
     */
    private static function domainModelFolders(): array
    {
        $folders = DomainFileReader::domainFolders('src/Models');

        return array_map(fn (string $folder) => substr($folder, strlen(base_path()) + 1), $folders);
    }

    /**
     * The table.column of each agent or session column the migrations under the paths create.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function columnsAt(array $paths): array
    {
        return self::textsOf(self::validatorFindings(AgentColumnValidator::class, $paths));
    }

    /**
     * The Class::method() of each model method under the paths that names a stack target or an agent context.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function methodsAt(array $paths): array
    {
        return self::textsOf(self::validatorFindings(AgentModelMethodValidator::class, $paths));
    }

    /**
     * The text of each fault after its line, in file order.
     *
     * @param  array<string, list<mixed>>  $findings
     * @return list<string>
     */
    private static function textsOf(array $findings): array
    {
        $faults = array_merge([], ...array_values($findings));

        return array_map(fn (string $fault) => explode("\t", $fault)[1], $faults);
    }
}
