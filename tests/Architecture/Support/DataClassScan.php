<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every concrete class of a Data or Values namespace, with the folder word it sits under, so a test can ask whether
 * it is a Spatie data class; *DataFields builders and the Laravel Data support folders (SUPPORT_FOLDERS) are left out.
 *
 * @extends ArchitectureValidator<array{line: int, class: string, folder: string}>
 */
final readonly class DataClassScan extends ArchitectureValidator
{
    private const array FOLDERS = ['Data', 'Values'];

    private const array SUPPORT_FOLDERS = ['Attributes', 'Casts', 'Transformers', 'Validation', 'Normalizers', 'Mappers', 'Pipes'];

    public function key(): string
    {
        return 'data-classes-3';
    }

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
     */
    private static function isSupportFolder(array $pieces): bool
    {
        $dataAt = array_search('Data', $pieces, true);
        $next = $dataAt === false ? null : ($pieces[$dataAt + 1] ?? null);

        return in_array($next, self::SUPPORT_FOLDERS, true);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a plain class in a data folder and any class in a values folder are named', ['tests/Fixtures/DataClasses'], [['line' => 12, 'class' => 'Tests\Fixtures\DataClasses\Data\LabelDto', 'folder' => 'Data'], ['line' => 10, 'class' => 'Tests\Fixtures\DataClasses\Data\PlainLabel', 'folder' => 'Data'], ['line' => 12, 'class' => 'Tests\Fixtures\DataClasses\Values\OldLabel', 'folder' => 'Values']])];
    }
}
