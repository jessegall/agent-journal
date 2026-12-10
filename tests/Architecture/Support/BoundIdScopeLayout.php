<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Support\Resolver\EntryPath;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\Scopes\IdScope;
use App\Engine\Reflection\Reflector;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdListScope;
use Illuminate\Support\Str;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\VariadicPlaceholder;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\SourceEdit;

/**
 * Moves a class's #[Scoped] that keeps a model's records only by an id, or a list of ids, of what the method is handed
 * onto the resolver property of that model as #[EntryPath]: #[EntryPath] reads the id, and #[EntryPath, Many] the list.
 */
final class BoundIdScopeLayout
{
    private const array ID_SCOPES = [IdScope::class => 'Id', IdListScope::class => 'Ids'];

    /**
     * The code with each such scope moved onto its property; the code as it was when there is none.
     */
    public static function moved(ParsedFile $file): string
    {
        $edits = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! $class->isAbstract()) {
                array_push($edits, ...self::editsIn($file->code, $class));
            }
        }

        if ($edits !== [] && ! self::importsBind($file)) {
            $edits[] = self::bindImport($file);
        }

        usort($edits, self::isLater(...));

        return array_reduce($edits, self::applied(...), $file->code);
    }

    private static function importsBind(ParsedFile $file): bool
    {
        foreach (NodeIndex::findInstanceOf($file->statements, Use_::class) as $use) {
            foreach ($use->uses as $item) {
                if ($item->name->toString() === EntryPath::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The import of EntryPath after the file's last import; the code style orders it.
     */
    private static function bindImport(ParsedFile $file): SourceEdit
    {
        $uses = NodeIndex::findInstanceOf($file->statements, Use_::class);
        $last = end($uses);
        $import = 'use '.EntryPath::class.';';

        return $last === false
            ? SourceEdit::inserting(0, '')
            : SourceEdit::inserting($last->getEndFilePos() + 1, "\n{$import}");
    }

    /**
     * @return list<SourceEdit>
     */
    private static function editsIn(string $code, Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');
        $edits = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $scope = self::idScopeOf($attribute);
                $model = self::modelOf($attribute);
                $parameters = $constructor === null ? [] : self::resolversOf($constructor->params, $model);

                if ($scope === null || count($parameters) !== 1 || self::isBound($parameters[0])) {
                    continue;
                }

                $edits[] = SourceEdit::removingMember($code, $group);
                $edits[] = self::bindEdit($scope, $parameters[0]);
            }
        }

        return $edits;
    }

    /**
     * The id scope the attribute holds alone, when it is a #[Scoped] of one model and that one scope.
     */
    private static function idScopeOf(Attribute $attribute): Expr\New_|null
    {
        $isScoped = $attribute->name->toString() === Scoped::class && count($attribute->args) === 2;
        $scope = $isScoped ? $attribute->args[1]->value : null;
        $isIdScope = $scope instanceof Expr\New_ && $scope->class instanceof Name
            && isset(self::ID_SCOPES[$scope->class->toString()]);

        return $isIdScope ? $scope : null;
    }

    private static function modelOf(Attribute $attribute): string
    {
        $model = $attribute->args[0]->value ?? null;

        return $model instanceof Expr\ClassConstFetch && $model->class instanceof Name ? $model->class->toString() : '';
    }

    /**
     * @param  list<Param>  $parameters
     * @return list<Param>
     */
    private static function resolversOf(array $parameters, string $model): array
    {
        $found = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->type instanceof Name ? $parameter->type->toString() : '';
            $isResolver = Reflector::exists($type) && Reflector::extendsType($type, ModelResolver::class);

            if ($isResolver && $type::modelClass() === $model) {
                $found[] = $parameter;
            }
        }

        return $found;
    }

    private static function isBound(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === EntryPath::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Puts the bind first in the property's first attribute group, or in a group of its own when it has none.
     */
    private static function bindEdit(Expr\New_ $scope, Param $parameter): SourceEdit
    {
        $bind = self::bindFor($scope, $parameter);

        if ($parameter->attrGroups === []) {
            return SourceEdit::inserting($parameter->getStartFilePos(), "#[{$bind}]\n");
        }

        $first = $parameter->attrGroups[0]->attrs[0];

        return SourceEdit::inserting($first->getStartFilePos(), "{$bind}, ");
    }

    /**
     * The bind for the property: bare when the scope reads the name the property binds by, else naming it.
     */
    private static function bindFor(Expr\New_ $scope, Param $parameter): string
    {
        $suffix = self::ID_SCOPES[$scope->class instanceof Name ? $scope->class->toString() : ''];
        $name = $parameter->var instanceof Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
        $conventional = $suffix === 'Ids' ? Str::singular($name).$suffix : $name.$suffix;
        $path = self::pathOf($scope->args[0] ?? null);

        return $path === '' || $path === $conventional ? 'Bind' : "Bind('{$path}')";
    }

    /**
     * The path the scope is given, as a name or inside a EntryPath; empty when it is given none.
     */
    private static function pathOf(Arg|VariadicPlaceholder|null $argument = null): string
    {
        $value = $argument instanceof Arg ? $argument->value : null;

        if ($value instanceof Expr\New_ && $value->class instanceof Name && $value->class->toString() === EntryPath::class) {
            $value = $value->args[0]->value ?? null;
        }

        return $value instanceof String_ ? $value->value : '';
    }

    private static function isLater(SourceEdit $first, SourceEdit $second): int
    {
        return $second->start <=> $first->start;
    }

    private static function applied(string $code, SourceEdit $edit): string
    {
        return substr_replace($code, $edit->text, $edit->start, $edit->end - $edit->start);
    }
}
