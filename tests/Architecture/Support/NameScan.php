<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Contracts\Domain;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;
use PhpParser\Node\UseItem;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every resolved name a file uses, found in one visit of its parsed statements.
 */
final class NameScan
{
    /**
     * @param  ParsedFile  $file
     * @return list<NameUse>
     */
    public static function of(ParsedFile $file): array
    {
        return [
            ...self::imports($file),
            ...self::groupImports($file),
            ...self::names($file),
        ];
    }

    /**
     * @param  ParsedFile  $file
     * @return list<NameUse>
     */
    private static function imports(ParsedFile $file): array
    {
        $uses = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\Use_::class) as $import) {
            foreach ($import->uses as $item) {
                $line = $item->getStartLine();
                $name = $item->name->toString();
                $type = NameType::forImportType($import->type);

                $uses[] = new NameUse(
                    $file->path,
                    $line,
                    $name,
                    $type,
                );
            }
        }

        return $uses;
    }

    /**
     * @param  ParsedFile  $file
     * @return list<NameUse>
     */
    private static function groupImports(ParsedFile $file): array
    {
        $uses = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\GroupUse::class) as $group) {
            foreach ($group->uses as $item) {
                $type = $item->type === Stmt\Use_::TYPE_UNKNOWN ? $group->type : $item->type;
                $name = Name::concat($group->prefix, $item->name);

                $line = $item->getStartLine();
                $toString = $name->toString();
                $forImportType = NameType::forImportType($type);

                $uses[] = new NameUse(
                    $file->path,
                    $line,
                    $toString,
                    $forImportType,
                );
            }
        }

        return $uses;
    }

    /**
     * @param  ParsedFile  $file
     * @return list<NameUse>
     */
    private static function names(ParsedFile $file): array
    {
        $uses = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Name::class) as $name) {
            if (! self::isUse($name)) {
                continue;
            }

            $uses[] = new NameUse($file->path, $name->getStartLine(), $name->toString(), self::typeOf($name));
        }

        return $uses;
    }

    /**
     * Import lines are read whole by the import scans, and self, static and parent name no other class.
     */
    private static function isUse(Name $name): bool
    {
        $parent = $name->getAttribute('parent');

        if ($parent instanceof UseItem || $parent instanceof Stmt\GroupUse || $parent instanceof Stmt\Namespace_) {
            return false;
        }

        return ! $name->isSpecialClassName();
    }

    /**
     * @param  Name  $name
     * @return NameType
     */
    private static function typeOf(Name $name): NameType
    {
        $parent = $name->getAttribute('parent');

        return match (true) {
            $parent instanceof Expr\FuncCall => NameType::Function,
            $parent instanceof Expr\ConstFetch => NameType::Constant,
            $parent instanceof Expr\ClassConstFetch => self::classConstantType($parent),
            $parent instanceof Expr\StaticCall, $parent instanceof Expr\StaticPropertyFetch => NameType::StaticAccess,
            $parent instanceof Expr\New_ => NameType::Instantiation,
            $parent instanceof Stmt\Class_ => self::classStatementType($parent, $name),
            self::isStateEventParameter($parent, $name) => NameType::StateEventParameter,
            self::isType($parent, $name) => NameType::Type,
            default => NameType::Other,
        };
    }

    /**
     * @param  Expr\ClassConstFetch  $constantAccess
     * @return NameType
     */
    private static function classConstantType(Expr\ClassConstFetch $constantAccess): NameType
    {
        if ($constantAccess->name instanceof Identifier && $constantAccess->name->toLowerString() === 'class') {
            return NameType::ClassName;
        }

        return NameType::StaticAccess;
    }

    /**
     * @param  Expr\ClassConstFetch  $constantAccess
     * @return bool
     */
    public static function declaresOptionalRequirement(Expr\ClassConstFetch $constantAccess): bool
    {
        $item = $constantAccess->getAttribute('parent');
        $list = $item instanceof Node\ArrayItem ? $item->getAttribute('parent') : null;
        $return = $list instanceof Expr\Array_ ? $list->getAttribute('parent') : null;
        $method = $return instanceof Stmt\Return_ ? $return->getAttribute('parent') : null;
        $class = $method instanceof Stmt\ClassMethod ? $method->getAttribute('parent') : null;

        return $class instanceof Stmt\Class_
            && $class->extends?->toString() === Domain::class
            && $method->name->toString() === 'optionalRequires';
    }

    /**
     * The class an anonymous class extends is built where it is written: new class extends Message.
     */
    private static function classStatementType(Stmt\Class_ $class, Name $name): NameType
    {
        if ($class->isAnonymous() && $class->extends === $name) {
            return NameType::Instantiation;
        }

        return NameType::Other;
    }

    /**
     * @param  FunctionLike  $function
     * @return Node|null
     */
    private static function returnTypeOf(FunctionLike $function): Node|null
    {
        return $function->getReturnType();
    }

    /**
     * @param  mixed  $parent
     * @param  Name  $name
     * @return bool
     */
    private static function isType(mixed $parent, Name $name): bool
    {
        return match (true) {
            $parent instanceof NullableType, $parent instanceof UnionType, $parent instanceof IntersectionType => true,
            $parent instanceof Param => $parent->type === $name,
            $parent instanceof FunctionLike => self::returnTypeOf($parent) === $name,
            $parent instanceof Stmt\Property, $parent instanceof Stmt\ClassConst => $parent->type === $name,
            default => false,
        };
    }

    /**
     * @param  mixed  $parent
     * @param  Name  $name
     * @return bool
     */
    private static function isStateEventParameter(mixed $parent, Name $name): bool
    {
        return $parent instanceof Param && $parent->type === $name && StateEventParameter::matches($parent);
    }
}
