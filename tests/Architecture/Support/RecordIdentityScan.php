<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<string>
 */
final class RecordIdentityScan implements FileScan
{
    public function key(): string
    {
        return 'record-identities-3';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $findings = [];
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name === null) {
                continue;
            }

            $parent = $class->extends?->toString();

            if ($parent !== null && Reflector::matchesType($parent, Model::class) && ! Reflector::matchesType($name, Identifiable::class)) {
                $findings[] = "{$class->getStartLine()} {$name} must implement Identifiable";
            }

            $split = $this->splitIdentities($class, $name);

            if ($split !== [] && (Reflector::matchesType($name, Command::class) || Reflector::matchesType($name, Event::class))) {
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
}
