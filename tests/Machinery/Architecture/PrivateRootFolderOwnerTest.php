<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PrivateRootFolderScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Only the subject that owns a private root folder names it: the accounts belong to accounts, profiles, sign-in, drivers and
 * hooks, the sharing secrets and tunnel folders to sharing and its gateways, the hook runtime folder to hooks and the
 * relay (story 64), and the file primitives behind the Files contract name every root folder.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app/ and the domains.')]
final class PrivateRootFolderOwnerTest extends TestCase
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

            use App\Support\Files\Enums\RootFolder;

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
}
