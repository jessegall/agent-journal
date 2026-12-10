<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Each place a file names a private root folder of the file funnel, such as RootFolder::Accounts, with its line and the case.
 *
 * @extends ArchitectureValidator<array{line: int, rootFolder: string}>
 */
final readonly class PrivateRootFolderScan extends ArchitectureValidator
{
    /**
     * The private root folders, by case name.
     */
    private const array PRIVATE_ROOT_FOLDERS = ['Accounts', 'SharingSecrets', 'SharingTunnels'];

    private const string ROOT_FOLDER = 'App\Deprecated\Support\Files\Enums\RootFolder';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'private-rootFolders-1';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\ClassConstFetch::class) as $fetch) {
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

    // ----------[ Tests ]----------

    /**
     * Only the subject that owns a private root folder names it: the accounts belong to accounts, profiles, sign-in, drivers and
     * hooks, the sharing secrets and tunnel folders to sharing and its gateways, the hook runtime folder to hooks and the
     * relay (story 64), and the file primitives behind the Files contract name every root folder.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * The subject words of the file paths that may name each private root folder: accounts, their sign-in and the drivers
             * that run in them; sharing and its gateways.
             */
            private const array OWNERS = [
                'Accounts' => '#Account|Profile|Hook|SignIn|Driver#',
                'SharingSecrets' => '#Shar(e|ing)|Gateway#',
                'SharingTunnels' => '#Shar(e|ing)|Gateway#',
            ];

            /**
             * The file primitives behind the Files contract, which name every root folder.
             */
            private const string FILE_PRIMITIVES = '#^app/(Support/(LocalFiles|RootFolderPaths|PathConfinement)|Enums/RootFolder)\.php$#';

            public function test_only_the_owner_of_a_private_root_folder_names_it(): void
            {
                $this->assertNoResults(self::strangersIn(base_path()));
            }

            public function test_a_private_root_folder_named_outside_its_owner_is_found_and_one_inside_passes(): void
            {
                $project = sys_get_temp_dir().'/private-place-owner-'.bin2hex(random_bytes(6));
                mkdir("{$project}/app/Processes", 0o755, true);
                mkdir("{$project}/app/Profiles", 0o755, true);
                $code = <<<'PHP'
                <?php
                
                namespace App\Probe;
                
                use App\Deprecated\Support\Files\Enums\RootFolder;
                
                function rootFolder(): RootFolder
                {
                    return RootFolder::Accounts;
                }
                
                PHP;
                file_put_contents("{$project}/app/Processes/Probe.php", $code);
                file_put_contents("{$project}/app/Profiles/Probe.php", $code);

                try {
                    $this->assertSame(['app/Processes/Probe.php:9'], self::locationsOf(self::strangersIn($project)));
                } finally {
                    unlink("{$project}/app/Processes/Probe.php");
                    unlink("{$project}/app/Profiles/Probe.php");
                    rmdir("{$project}/app/Processes");
                    rmdir("{$project}/app/Profiles");
                    rmdir("{$project}/app");
                    rmdir($project);
                }
            }

            /**
             * Each file:line outside its owner's folders that names a private root folder, with the root folder it names.
             *
             * @return list<string>
             */
            public static function strangersIn(string $projectRoot): array
            {
                $folders = ["{$projectRoot}/app", ...DomainFileReader::foldersMatching("{$projectRoot}/domain/*/src")];
                $strangers = [];

                foreach (ArchitectureTester::findingsByFile(PrivateRootFolderScan::class, DomainFileReader::in($folders)) as $path => $found) {
                    $relative = substr($path, strlen($projectRoot) + 1);

                    foreach ($found as $result) {
                        $owned = preg_match(self::OWNERS[$result['rootFolder']], "/{$relative}") === 1
                            || preg_match(self::FILE_PRIMITIVES, $relative) === 1;

                        if (! $owned) {
                            $strangers[] = "{$relative}:{$result['line']} names RootFolder::{$result['rootFolder']}";
                        }
                    }
                }

                return $strangers;
            }
        };
    }
}
