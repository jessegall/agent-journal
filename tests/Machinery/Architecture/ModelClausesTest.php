<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\ModelClauseValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A model writes a query clause (a where, an order, a when, a join) only inside a named scope or a relation; its other
 * methods chain scopes and end the query. ModelClauseValidator lists every other.
 */
#[TimeLimit(seconds: 15, reason: 'A cold scan cache parses every model file.')]
final class ModelClausesTest extends TestCase
{
    private const string HOW_TO_FIX = 'Name each clause as a scope under Scopes and chain it: ';

    private const string FIXTURE = 'tests/Fixtures/ModelClauses/WhereOutsideAScope.php';

    public function test_every_model_writes_its_clauses_only_in_scopes_and_relations(): void
    {
        $output = $this->validateOutput(...self::modelPaths());

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_a_clause_outside_a_scope_is_listed_and_the_scope_is_not(): void
    {
        $output = $this->validateOutput(self::FIXTURE);

        $this->assertStringContainsString(self::FIXTURE.':20', $output);
        $this->assertStringNotContainsString(self::FIXTURE.':31', $output);
    }

    private function validateOutput(string ...$paths): string
    {
        return self::validatorFaults(ModelClauseValidator::class, ...$paths);
    }
}
