<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Command;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The bus commands a file declares: each concrete class that extends Command or a base command, with whether it
 * carries a projectId.
 *
 * @extends ArchitectureValidator<array{class: string, hasProjectId: bool}>
 */
final readonly class CommandDeclarationScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'command-declaration-2';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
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
        $extendsCommand = $parent === Command::class || ParsedFile::extendsType($parent, Command::class);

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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a command outside its group entity or project and a group outside its entity are found', ['tests/Fixtures/CommandGroups'], [['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\AddNote\AddNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote\RenameNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\TagNote\TagNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Pins\Commands\AddPin\AddPinCommand', 'hasProjectId' => false]]), new FixtureCase('every command belongs to its group', ['tests/Fixtures/CommandGroups'], [['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\AddNote\AddNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote\RenameNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\TagNote\TagNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Pins\Commands\AddPin\AddPinCommand', 'hasProjectId' => false]])];
    }
}
