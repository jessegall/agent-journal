<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\DataCollection;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Data;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every concrete class of a Data or Values namespace, with the folder word it sits under, so a test can ask whether
 * it is a Spatie data class; *DataFields builders and the Laravel Data support folders (SUPPORT_FOLDERS) are left out.
 *
 * @extends CodeValidator<array{line: int, class: string, folder: string}>
 */
final readonly class DataClassScan extends CodeValidator
{
    private const array FOLDERS = ['Data', 'Values'];

    private const array SUPPORT_FOLDERS = [
        'Attributes',
        'Builders',
        'Casts',
        'Exceptions',
        'Transformers',
        'Validation',
        'Normalizers',
        'Mappers',
        'Pipes',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'data-classes-4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $pieces = $namespace->name?->getParts() ?? [];
            $folder = array_values(array_intersect($pieces, self::FOLDERS));

            if ($folder === [] || self::isSupportFolder($pieces)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($namespace->stmts, Class_::class) as $class) {
                $isBuilder = $class->name !== null && str_ends_with($class->name->toString(), 'DataFields');

                if ($class->name === null || $class->isAbstract() || $isBuilder) {
                    continue;
                }

                $found[] = [
                    'line' => $class->getStartLine(),
                    'class' => implode('\\', $pieces).'\\'.$class->name->toString(),
                    'folder' => $folder[0],
                ];
            }
        }

        return $found;
    }

    /**
     * Whether the namespace is a Data folder's support folder, such as App\\Data\\Casts.
     *
     * @param  list<string>  $pieces
     * @return bool
     */
    private static function isSupportFolder(array $pieces): bool
    {
        $dataAt = array_search('Data', $pieces, true);
        $next = $dataAt === false ? null : ($pieces[$dataAt + 1] ?? null);

        return in_array($next, self::SUPPORT_FOLDERS, true);
    }

    /**
     * The plain classes in a Data folder and every class in a Values folder.
     *
     * @param  array<string, list<array{line: int, class: string, folder: string}>>  $facts
     * @return list<string>
     */
    public static function faultsOf(array $facts): array
    {
        $faults = [];

        foreach (array_merge([], ...array_values($facts)) as $finding) {
            if ($finding['folder'] === 'Values' || ! self::isSpatieClass($finding['class'])) {
                $faults[] = $finding['class'];
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * Whether the class is a value class of Spatie or its collection of them.
     */
    private static function isSpatieClass(string $class): bool
    {
        return Reflector::matchesType($class, BaseData::class) || Reflector::matchesType($class, DataCollection::class);
    }

    // ----------[ Tests ]----------

    /**
     * Value objects are Spatie data classes in their subject's Data folder: no Values folder is kept, and every
     * concrete class of a Data folder extends Dto, Data or Resource, a builder of a Data class aside.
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
                return [
                    new FixtureCase('a plain class in a data folder and any class in a values folder are named', ['tests/Fixtures/DataClasses'], [
                        [
                            'line' => 12,
                            'class' => 'Tests\Fixtures\DataClasses\Data\LabelDto',
                            'folder' => 'Data',
                        ],
                        [
                            'line' => 10,
                            'class' => 'Tests\Fixtures\DataClasses\Data\PlainLabel',
                            'folder' => 'Data',
                        ],
                        [
                            'line' => 12,
                            'class' => 'Tests\Fixtures\DataClasses\Values\OldLabel',
                            'folder' => 'Values',
                        ],
                    ]),
                ];
            }

            public function test_a_plain_class_in_a_data_folder_and_any_class_in_a_values_folder_are_named(): void
            {
                $this->assertSame(
                    [
                        'Tests\\Fixtures\\DataClasses\\Data\\PlainLabel',
                        'Tests\\Fixtures\\DataClasses\\Values\\OldLabel',
                    ],
                    self::faultsIn([base_path('tests/Fixtures/DataClasses')]),
                );
            }

            public function test_every_data_class_is_a_spatie_class_and_no_values_folder_is_left(): void
            {
                $this->assertNoResults(self::faultsIn([app_path(), ...DomainFileReader::domainCode()]));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function faultsIn(array $folders): array
            {
                return DataClassScan::faultsOf(CodeValidatorRegistry::findingsInFolders(DataClassScan::class, $folders));
            }
        };
    }
}
