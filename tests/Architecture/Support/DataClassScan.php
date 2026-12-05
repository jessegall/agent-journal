<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every concrete class declared in a Data or a Values namespace, with its full name and the folder word it sits under,
 * so a test can ask whether it is a Spatie data class; a builder named for the Data it fills (*DataFields) and the
 * Laravel Data support in a Data folder's Casts, Transformers, Validation, Normalizers or Mappers folder are left out.
 *
 * @implements FileScan<array{line: int, class: string, folder: string}>
 */
final readonly class DataClassScan implements FileScan
{
    private const array FOLDERS = ['Data', 'Values'];

    private const array SUPPORT_FOLDERS = ['Attributes', 'Casts', 'Transformers', 'Validation', 'Normalizers', 'Mappers'];

    public function key(): string
    {
        return 'data-classes-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $pieces = $namespace->name?->getParts() ?? [];
            $folder = array_values(array_intersect($pieces, self::FOLDERS));

            if ($folder === [] || self::isSupportFolder($pieces)) {
                continue;
            }

            foreach (new NodeFinder()->findInstanceOf($namespace->stmts, Class_::class) as $class) {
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
}
