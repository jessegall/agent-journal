<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\Models\Support\Contracts\Identifiable;
use App\States\Contracts\Events\Event;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class RecordIdentityScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'record-identities-3';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name === null) {
                continue;
            }

            $parent = $class->extends?->toString();

            if ($parent !== null && ParsedFile::matchesType($parent, Model::class) && ! ParsedFile::matchesType($name, Identifiable::class)) {
                $findings[] = "{$class->getStartLine()} {$name} must implement Identifiable";
            }

            $split = $this->splitIdentities($class, $name);

            if ($split !== [] && (ParsedFile::matchesType($name, Command::class) || ParsedFile::matchesType($name, Event::class))) {
                array_push($findings, ...$split);
            }
        }

        return $findings;
    }

    /**
     * @return list<string>
     */
    private function splitIdentities(Class_ $class, string $name): array
    {
        $fields = [];
        $findings = [];
        $constructor = $class->getMethod('__construct');

        if ($constructor === null) {
            return [];
        }

        foreach ($constructor->params as $parameter) {
            if ($this->isStringField($parameter) && $parameter->var instanceof Variable
                && is_string($parameter->var->name)) {
                $field = strtolower(str_replace('_', '', $parameter->var->name));
                $fields[$field] = $parameter;
            }
        }

        foreach ($fields as $field => $parameter) {
            $stem = self::identityStemOf($field);

            if ($stem !== null && (isset($fields[$stem.'id']) || ($stem === 'link' && isset($fields['recordid'])))) {
                $findings[] = "{$parameter->getStartLine()} {$name} takes a separate {$stem} type and ID";
            }
        }

        return $findings;
    }

    /**
     * The subject a field names the type or key of, such as target for targetKey; none for any other field.
     */
    private static function identityStemOf(string $field): string|null
    {
        foreach (['type', 'key'] as $ending) {
            if (str_ends_with($field, $ending)) {
                return substr($field, 0, -strlen($ending));
            }
        }

        return null;
    }

    private function isStringField(Param $parameter): bool
    {
        $type = $parameter->type;

        if ($type instanceof NullableType) {
            $type = $type->type;
        }

        if ($type instanceof UnionType) {
            return array_any($type->types, $this->isStringType(...));
        }

        return $type instanceof Identifier && $this->isStringType($type);
    }

    private function isStringType(Identifier|Name|IntersectionType $type): bool
    {
        return $type instanceof Identifier && $type->toString() === 'string';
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
                return [new FixtureCase('separate fields are reported on both commands and events', ['tests/Deprecated/Fixtures/RecordIdentities/SplitRecordCommand.php', 'tests/Deprecated/Fixtures/RecordIdentities/SplitRecordEvent.php', 'tests/Deprecated/Fixtures/RecordIdentities/SplitTargetCommand.php'], ['14 Tests\Fixtures\RecordIdentities\SplitRecordCommand takes a separate source type and ID', '12 Tests\Fixtures\RecordIdentities\SplitRecordEvent takes a separate  type and ID', '16 Tests\Fixtures\RecordIdentities\SplitTargetCommand takes a separate target type and ID'])];
            }
        };
    }
}
