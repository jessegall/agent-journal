<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each place a file names a private root folder of the file funnel, such as RootFolder::Accounts, with its line and the case.
 *
 * @implements FileScan<array{line: int, rootFolder: string}>
 */
final readonly class PrivateRootFolderScan implements FileScan
{
    /**
     * The private root folders, by case name.
     */
    private const array PRIVATE_ROOT_FOLDERS = ['Accounts', 'SharingSecrets', 'SharingTunnels'];

    private const string ROOT_FOLDER = 'App\Support\Files\Enums\RootFolder';

    public function key(): string
    {
        return 'private-rootFolders-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $results = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Expr\ClassConstFetch::class) as $fetch) {
            if (! $fetch->class instanceof Node\Name || ! $fetch->name instanceof Node\Identifier) {
                continue;
            }

            $case = $fetch->name->toString();

            if ($fetch->class->toString() === self::ROOT_FOLDER && in_array($case, self::PRIVATE_ROOT_FOLDERS, true)) {
                $results[] = ['line' => $fetch->getStartLine(), 'rootFolder' => $case];
            }
        }

        return $results;
    }
}
