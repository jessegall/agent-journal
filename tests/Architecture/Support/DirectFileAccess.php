<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Support\Files\Enums\RootFolderExemption;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;

/**
 * The direct file access sites of the project's code, found by FileFunctionScan, against the checked-in list of the
 * sites still waiting to move to the Files funnel. A site is one file and one form, without a line number, so an
 * unrelated edit never changes the list.
 */
final readonly class DirectFileAccess
{
    public const string WAITING_LIST = 'tools/refactoring/naming/direct-file-access-sites.txt';

    /**
     * The Files area's code that touches the disk, behind the Files contract.
     */
    public const array FILES_AREA = [
        'app/Deprecated/Support/Files/Enums/EntryType.php',
        'app/Deprecated/Providers/FilesServiceProvider.php',
        'app/Deprecated/Support/Files/ClosedFolderList.php',
        'app/Deprecated/Support/ProjectCode.php',
        'app/Deprecated/Support/Files/FileContentCache.php',
        'app/Deprecated/Support/Files/FileService.php',
        'app/Deprecated/Support/Files/FileWriter.php',
        'app/Deprecated/Support/Files/FolderWalker.php',
        'app/Deprecated/Support/Files/PathConfinement.php',
        'app/Deprecated/Support/Files/RootFolderPathReader.php',
        'app/Deprecated/Support/Files/Dtos/FileStat.php',
    ];

    /**
     * @param  array<string, list<array{line: int, form: string, instead: string, exemption: string|null}>>  $results  by path from the root
     */
    private function __construct(private string $projectRoot, private array $results) {}

    /**
     * The findings in app/ and every domain's src folder.
     */
    public static function across(string $projectRoot): self
    {
        $folders = ["{$projectRoot}/app", ...DomainFileReader::foldersMatching("{$projectRoot}/domain/*/src")];
        $results = [];

        foreach (ArchitectureTester::findingsByFile(FileFunctionScan::class, DomainFileReader::in($folders)) as $path => $found) {
            if ($found !== []) {
                $results[substr($path, strlen($projectRoot) + 1)] = $found;
            }
        }

        return new self($projectRoot, $results);
    }

    /**
     * The same findings without those of one folder, given from the project root.
     */
    /**
     * The sites outside every file of the Files area.
     */
    public function outsideTheFilesArea(): self
    {
        $found = $this;

        foreach (self::FILES_AREA as $path) {
            $found = $found->outside($path);
        }

        return $found;
    }

    public function outside(string $folder): self
    {
        return new self($this->projectRoot, array_filter(
            $this->results,
            fn (string $path) => $path !== $folder && ! str_starts_with($path, rtrim($folder, '/').'/'),
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * Each file and form found, as the list writes them, sorted: a site still waiting to move as 'path form', and a
     * site the user settled as outside the root folders as 'exempt Reason path form', which sorts after them.
     *
     * @return list<string>
     */
    public function sites(): array
    {
        $sites = [];

        foreach ($this->results as $path => $found) {
            foreach ($found as $result) {
                $sites[] = self::lineOf($path, $result);
            }
        }

        $sites = array_values(array_unique($sites));
        sort($sites);

        return $sites;
    }

    /**
     * The sites the list holds, its comment lines left out.
     *
     * @return list<string>
     */
    public function listedSites(): array
    {
        $lines = file("{$this->projectRoot}/".self::WAITING_LIST, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_values(array_filter($lines, fn (string $line) => ! str_starts_with($line, '#')));
    }

    /**
     * What differs from the list: each new site with its lines and the Files method to use instead, and each listed
     * site the code no longer has.
     */
    public function report(): string
    {
        $listed = $this->listedSites();
        $lines = [];

        foreach ($this->results as $path => $found) {
            foreach ($found as $result) {
                if (! in_array(self::lineOf($path, $result), $listed, true)) {
                    $lines[] = "  new: {$path}:{$result['line']} {$result['form']}, use {$result['instead']}";
                }
            }
        }

        foreach (array_diff($listed, $this->sites()) as $gone) {
            $lines[] = "  gone: {$gone} is listed but no longer in the code; remove its line from ".self::WAITING_LIST;
        }

        return implode("\n", $lines);
    }

    /**
     * The list as it is written: a header with the counts, then one site per line, the exempt ones last.
     */
    public function listText(): string
    {
        $sites = $this->sites();
        $exempt = count(array_filter($sites, fn (string $site) => str_starts_with($site, 'exempt ')));
        $waiting = count($sites) - $exempt;

        return <<<TEXT
        # The direct file access sites outside the Files area: {$waiting} still waiting to move to App\\Support\\Files\\Contracts\\FileService,
        # and {$exempt} exempt. One line per file and form, without line numbers. A task that moves a site removes its own
        # lines here, in the same task; the waiting part only shrinks. An 'exempt' line names a method marked
        # #[OutsideTheRootFolder(RootFolderExemption::...)], for a reason the user settled.
        # tests/Architecture/DirectFileAccessTest.php fails on a site that is not listed and on a listed site the code no
        # longer has. Regenerate with: php tools/refactor direct-file-sites --apply
        # The exemptions:

        TEXT.self::exemptionLines().implode("\n", $sites)."\n";
    }

    /**
     * One comment line per exemption the user settled, with its reason.
     */
    private static function exemptionLines(): string
    {
        $lines = array_map(
            fn (RootFolderExemption $exemption) => "#   {$exemption->name}: {$exemption->description()}\n",
            RootFolderExemption::cases(),
        );

        return implode('', $lines)."\n";
    }

    /**
     * @param  array{line: int, form: string, instead: string, exemption: string|null}  $result
     */
    private static function lineOf(string $path, array $result): string
    {
        return $result['exemption'] === null
            ? "{$path} {$result['form']}"
            : "exempt {$result['exemption']} {$path} {$result['form']}";
    }
}
