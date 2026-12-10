<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\CallScan;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Fixtures\Models\ModelConvention\ModelConventionDomain;

/**
 * Every model declares no fillable columns, is never open to mass assignment, is keyed by a ULID and can be linked, and
 * no call opens a model to mass assignment.
 *
 * @extends ArchitectureValidator<Violation>
 */
final readonly class DomainModelConventionValidator extends ArchitectureValidator
{
    /**
     * Calls that open a model to mass assignment in vendor code the name scan never reads.
     */
    private const array OPENING_CALLS = [
        'unguard',
        'unguarded',
        'mergefillable',
        'fillable',
        'guard',
        'forcefill',
        'forcecreate',
    ];

    private const string PROJECT_NAMESPACE = '/^(App|Domain|Tests)\\\\/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'domain-model-convention:1';
    }

    public function collect(ParsedFile $file): array
    {
        $violations = [];

        foreach ($file->reflectors() as $declaration) {
            if ($declaration->isSubclassOf(Model::class) && ! $declaration->isAbstract()) {
                array_push($violations, ...$this->modelViolations($file->path, $declaration));
            }
        }

        array_push($violations, ...$this->openingCalls($file));

        return $violations;
    }

    public function message(): string
    {
        return 'Write a model\'s columns as properties, never open it to mass assignment, key it by a ULID and make it '
            .'linkable.';
    }

    /**
     * @param  Reflector<object>  $declaration
     * @return list<Violation>
     */
    private function modelViolations(string $path, Reflector $declaration): array
    {
        $line = $declaration->startLine();
        $class = $declaration->name();
        $model = $declaration->newInstance();
        $violations = [];

        if ($this->declaresFillable($declaration)) {
            $violations[] = new Violation($path, $line, $class, 'none', 'none', ViolationType::FillableDeclared);
        }

        if ($model instanceof Model && $model->getGuarded() === []) {
            $violations[] = new Violation($path, $line, $class, 'none', 'none', ViolationType::OpenModel);
        }

        $traits = class_uses_recursive($class);

        $isKeyedByUlid = in_array(HasUlids::class, $traits, true) && $model instanceof Model
            && $model->getKeyType() === 'string';

        if (! $isKeyedByUlid) {
            $violations[] = new Violation($path, $line, $class, 'none', 'none', ViolationType::KeyNotUlid);
        }

        if (! in_array(Linkable::class, $traits, true)) {
            $violations[] = new Violation($path, $line, $class, 'none', 'none', ViolationType::ModelNotLinkable);
        }

        return $violations;
    }

    /**
     * @return list<Violation>
     */
    private function openingCalls(ParsedFile $file): array
    {
        $violations = [];

        foreach (CallScan::of($file) as $call) {
            if (in_array(strtolower($call['method']), self::OPENING_CALLS, true)) {
                $violations[] = new Violation(
                    $file->path,
                    $call['line'],
                    $call['method'].'()',
                    'none',
                    'none',
                    ViolationType::OpeningModelCall,
                );
            }
        }

        return $violations;
    }

    /**
     * Whether the model or a project parent declares fillable columns, by a #[Fillable] attribute or a $fillable list:
     * a model writes its columns as properties, so it needs none. A package's own model, such as the passkey, keeps the
     * list its package writes through.
     *
     * @param  Reflector<object>  $model
     */
    private function declaresFillable(Reflector $model): bool
    {
        foreach ($model->lineage() as $declaration) {
            if (self::regexMatch(self::PROJECT_NAMESPACE, $declaration->name()) !== 1) {
                continue;
            }

            $listsFillable = array_any(
                $declaration->declaredProperties(),
                fn (ReflectedProperty $property) => $property->name() === 'fillable',
            );

            if ($declaration->hasAttribute(Fillable::class) || $listsFillable) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * Every domain and core model declares no fillable columns, as it writes its columns as properties, is never open to
     * mass assignment, is keyed by a ULID and can be linked.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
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
        };
    }
}
