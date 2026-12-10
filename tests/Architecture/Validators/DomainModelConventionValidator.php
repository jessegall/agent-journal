<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Mcp\Concerns\Linkable;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\CallScan;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Support\ScanCache\ParsedFile;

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
}
