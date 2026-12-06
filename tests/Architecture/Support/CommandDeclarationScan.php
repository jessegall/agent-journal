<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Command;
use App\Support\Reflection\Reflector;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The bus commands a file declares: each concrete class that extends Command or a base command, with whether it
 * carries a projectId.
 *
 * @implements FileScan<array{class: string, hasProjectId: bool}>
 */
final readonly class CommandDeclarationScan implements FileScan
{
    public function key(): string
    {
        return 'command-declaration-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null || ! self::isCommand($class)) {
                continue;
            }

            $found[] = ['class' => $class->namespacedName->toString(), 'hasProjectId' => self::carriesProjectId($class)];
        }

        return $found;
    }

    /**
     * A command a handler takes: a class that is not abstract and extends Command or a domain's base command, such as
     * ProjectCommand.
     */
    private static function isCommand(Class_ $class): bool
    {
        $parent = $class->extends?->toString() ?? '';
        $extendsCommand = $parent === Command::class || Reflector::extendsType($parent, Command::class);

        return ! $class->isAbstract() && $extendsCommand;
    }

    private static function carriesProjectId(Class_ $class): bool
    {
        $parameters = $class->getMethod('__construct')->params ?? [];
        $promoted = array_any($parameters, self::isPromotedProjectId(...));
        $declared = array_any($class->getProperties(), self::isProjectIdProperty(...));

        return $promoted || $declared;
    }

    private static function isPromotedProjectId(Param $parameter): bool
    {
        return $parameter->flags !== 0 && $parameter->var instanceof Variable
            && $parameter->var->name === 'projectId';
    }

    private static function isProjectIdProperty(Property $property): bool
    {
        return array_any($property->props, fn ($declared) => $declared->name->toString() === 'projectId');
    }
}
