<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Architecture\Validators\DomainModelConventionValidator;
use Tests\Fixtures\Models\ModelConvention\ModelConventionDomain;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every domain and core model declares no fillable columns, as it writes its columns as properties, is never open to
 * mass assignment, is keyed by a ULID and can be linked.
 */
#[TimeLimit(seconds: 15, reason: 'It reads the facts of the one walk of the project.')]
final class DomainModelConventionTest extends TestCase
{
    public function test_each_model_is_judged_by_what_laravel_really_does_with_it(): void
    {
        $violations = $this->violationsIn('/Models', [ViolationType::FillableDeclared, ViolationType::OpenModel]);

        $actual = $this->typesByModel($violations);
        $this->assertSame([
            'AttributeAndPropertyModel' => 'fillable-declared',
            'EmptyGuardedModel' => 'open-model',
            'EmptyGuardedPropertyModel' => 'open-model',
            'EmptyListModel' => 'fillable-declared',
            'InheritedPropertyModel' => 'fillable-declared',
            'OpenPivot' => 'open-model',
            'PropertyOnlyModel' => 'fillable-declared',
            'UnguardedModel' => 'open-model',
        ], $actual);
    }

    public function test_every_call_that_opens_a_model_fails(): void
    {
        $violations = $this->violationsIn('/Calls', [ViolationType::OpeningModelCall]);

        $actual = array_map(fn (Violation $violation) => $violation->subject, $violations);
        $this->assertSame(
            ['forceCreate()', 'forceFill()', 'guard()', 'mergeFillable()', 'fillable()', 'unguard()', 'unguarded()'],
            $actual,
        );
    }

    public function test_a_model_without_a_ulid_key_or_links_fails(): void
    {
        $violations = $this->violationsIn('/Identity', [ViolationType::KeyNotUlid, ViolationType::ModelNotLinkable]);

        $actual = $this->typesByModel($violations);
        $this->assertSame(
            ['IntegerKeyModel' => 'key-not-ulid', 'UnlinkedModel' => 'model-not-linkable'],
            $actual,
        );
    }

    #[TimeLimit(seconds: 45, reason: 'A cold cache reads the full tree and resolves each model through Laravel.')]
    public function test_the_models_of_the_domains_and_the_core_follow_rule_six(): void
    {
        $violations = ArchitectureTester::findingsOf(DomainModelConventionValidator::class);

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    /**
     * What the rule finds in a folder of the fixture domain, of the types asked for.
     *
     * @param  list<ViolationType>  $types
     * @return list<Violation>
     */
    private function violationsIn(string $folder, array $types): array
    {
        $found = ArchitectureTester::findings(DomainModelConventionValidator::class, [$this->fixtureFolder().$folder]);

        return array_values(array_filter(
            $found,
            fn (Violation $violation) => in_array($violation->type, $types, true),
        ));
    }

    /**
     * @param  list<Violation>  $violations
     * @return array<string, string>
     */
    private function typesByModel(array $violations): array
    {
        $types = [];

        foreach ($violations as $violation) {
            $types[class_basename($violation->subject)] = $violation->type->value;
        }

        ksort($types);

        return $types;
    }

    private function fixtureFolder(): string
    {
        return DomainRegistry::from([ModelConventionDomain::class])->get('ModelConvention')->folder;
    }
}
