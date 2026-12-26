<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A class, enum or interface that names an interface which another one it names already extends. Each fault is
 * "line<TAB>Type names Interface, which Full\Other already extends".
 *
 * @extends CodeValidator<string>
 */
final readonly class RepeatedInterfaceValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'repeated-interfaces:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            array_push($faults, ...self::faultsOf($type));
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Leave out an interface that another one beside it already extends, with the import that is left over.';
    }

    /**
     * The faults of one type: one for each interface it names that another one brings along.
     *
     * @param  ClassLike  $type
     * @return list<string>
     */
    private static function faultsOf(ClassLike $type): array
    {
        $names = array_map(static fn (Name $name): string => $name->toString(), self::interfacesOf($type));
        $faults = [];

        foreach ($names as $name) {
            $other = array_find($names, ParsedFile::extendsType(?, $name));

            if ($other === null) {
                continue;
            }

            $short = class_basename($name);

            $faults[] = "{$type->getStartLine()}\t{$type->name} names {$short}, which {$other} already extends";
        }

        return $faults;
    }

    /**
     * The interfaces the type names itself.
     *
     * @param  ClassLike  $type
     * @return array<Name>
     */
    private static function interfacesOf(ClassLike $type): array
    {
        return match (true) {
            $type instanceof Class_, $type instanceof Enum_ => $type->implements,
            $type instanceof Interface_ => $type->extends,
            default => [],
        };
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $contracts = 'App\Engine\Domains\Contracts';

                return [
                    new FixtureCase(
                        'a class, an enum and an interface that name one twice are found, two unrelated ones are not',
                        ['tests/Fixtures/RepeatedInterfaces'],
                        [
                            "14\tLampsApi names DomainApi, which {$contracts}\\ResourceApi already extends",
                            "16\tBulbsApi names DomainApi, which {$contracts}\\ResourceApi already extends",
                            "16\tBulbsApi names ResourceStore, which {$contracts}\\DomainApi already extends",
                            "18\tLampColor names DomainApi, which {$contracts}\\ResourceApi already extends",
                        ],
                    ),
                ];
            }
        };
    }
}
