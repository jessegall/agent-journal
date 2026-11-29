<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\DomainEntry;
use App\Support\DomainRegistry;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\ModelConventions;
use Tests\Architecture\Support\Violation;
use Tests\Fixtures\Models\Shop\ShopDomain;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every domain and core model declares no fillable columns, as it writes its columns as properties, is never open to
 * mass assignment, is keyed by a ULID and can be linked.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class DomainModelConventionTest extends TestCase
{
    public function test_each_model_is_judged_by_what_laravel_really_does_with_it(): void
    {
        $violations = ModelConventions::modelViolations(DomainFiles::in([$this->fixtureFolder().'/Models']));

        $this->assertSame([
            'AttributeAndPropertyModel' => 'fillable-declared',
            'EmptyGuardedModel' => 'open-model',
            'EmptyGuardedPropertyModel' => 'open-model',
            'EmptyListModel' => 'fillable-declared',
            'InheritedPropertyModel' => 'fillable-declared',
            'OpenPivot' => 'open-model',
            'PropertyOnlyModel' => 'fillable-declared',
            'UnguardedModel' => 'open-model',
        ], $this->typesByModel($violations));
    }

    public function test_every_call_that_opens_a_model_fails(): void
    {
        $violations = ModelConventions::openingCalls(DomainFiles::in([$this->fixtureFolder().'/Calls']));

        $this->assertSame(
            ['forceCreate()', 'forceFill()', 'guard()', 'mergeFillable()', 'fillable()', 'unguard()', 'unguarded()'],
            array_map(fn (Violation $violation) => $violation->subject, $violations),
        );
    }

    public function test_a_model_without_a_ulid_key_or_links_fails(): void
    {
        $violations = ModelConventions::identityViolations(DomainFiles::in([$this->fixtureFolder().'/Identity']));

        $this->assertSame(
            ['IntegerKeyModel' => 'key-not-ulid', 'UnlinkedModel' => 'model-not-linkable'],
            $this->typesByModel($violations),
        );
    }

    public function test_a_model_without_bounded_reads_fails(): void
    {
        $violations = ModelConventions::readPolicyViolations(DomainFiles::in([$this->fixtureFolder().'/Identity']));

        $this->assertSame(
            ['IntegerKeyModel', 'UnlinkedModel'],
            array_values(
                array_unique(array_map(fn (Violation $violation) => class_basename($violation->subject), $violations)),
            ),
        );
    }

    #[TimeLimit(seconds: 45, reason: 'A cold cache reads the full tree and resolves each model through Laravel.')]
    public function test_the_models_of_the_domains_and_the_core_follow_rule_six(): void
    {
        $files = DomainFiles::in([
            ...array_map(fn (DomainEntry $entry) => $entry->folder, $this->app->make(DomainRegistry::class)->all()),
            app_path(),
        ]);
        $violations = [
            ...ModelConventions::modelViolations($files),
            ...ModelConventions::openingCalls($files),
            ...ModelConventions::identityViolations($files),
            ...ModelConventions::readPolicyViolations($files),
        ];

        $this->assertNoFindings($violations, BoundaryReport::of($violations, base_path()));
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
        return DomainRegistry::from([ShopDomain::class])->get('Shop')->folder;
    }
}
