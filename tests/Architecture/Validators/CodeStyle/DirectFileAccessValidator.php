<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\DirectFileAccess;
use Tests\Architecture\Support\FileFunctionScan;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Only the Files area touches the disk: every other direct file function, directory iterator, Finder or Filesystem in
 * app/ and the domains is on the waiting list of sites still to move, or it is a finding. A listed site the code no
 * longer has is a finding too, so the list stays true and only shrinks. A site is one file and one form.
 *
 * @extends ArchitectureValidator<array{kind: string, line: string, where: string}>
 */
final readonly class DirectFileAccessValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'direct-file-access:1';
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [...parent::paths(), base_path(DirectFileAccess::WAITING_LIST)];
    }

    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);

        if ($relative === DirectFileAccess::WAITING_LIST) {
            return self::listedSitesIn($file->code);
        }

        if (self::isInTheFilesArea($relative)) {
            return [];
        }

        $sites = [];

        foreach (FileFunctionScan::of($file) as $result) {
            $sites[] = [
                'kind' => 'site',
                'line' => self::lineOf($relative, $result),
                'where' => "{$relative}:{$result['line']} {$result['form']}, use {$result['instead']}",
            ];
        }

        return $sites;
    }

    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $sites = array_filter($all, fn (array $fact) => $fact['kind'] === 'site');
        $listed = array_column(array_filter($all, fn (array $fact) => $fact['kind'] === 'listed'), 'line');
        $found = [];

        foreach ($sites as $site) {
            if (! in_array($site['line'], $listed, true)) {
                $found[] = "  new: {$site['where']}";
            }
        }

        foreach (array_diff($listed, array_column($sites, 'line')) as $gone) {
            $found[] = "  gone: {$gone} is listed but no longer in the code; remove its line from "
                .DirectFileAccess::WAITING_LIST;
        }

        return array_values(array_unique($found));
    }

    public function message(): string
    {
        return "Read, list, stat and write files through App\\Deprecated\\Support\\Files\\Contracts\\FileService:\n";
    }

    /**
     * The sites the list holds, its comment and empty lines left out.
     *
     * @return list<array{kind: string, line: string, where: string}>
     */
    private static function listedSitesIn(string $text): array
    {
        $lines = array_filter(explode("\n", $text), fn (string $line) => $line !== '' && ! str_starts_with($line, '#'));

        $sites = array_map(fn (string $line) => ['kind' => 'listed', 'line' => $line, 'where' => $line], $lines);

        return array_values($sites);
    }

    private static function isInTheFilesArea(string $relative): bool
    {
        return in_array($relative, DirectFileAccess::FILES_AREA, true);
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

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            private const string FIXTURE = 'tests/Deprecated/Fixtures/DirectFileAccessValidator/ReadsDisk.php';

            public function test_a_file_function_in_app_is_a_site_with_its_line_and_form(): void
            {
                $facts = $this->validator->collect($this->fileAt('app/Planted.php'));

                $this->assertSame('site', $facts[0]['kind']);
                $this->assertSame('app/Planted.php file_get_contents()', $facts[0]['line']);
                $this->assertStringStartsWith('app/Planted.php:11 file_get_contents(), use ', $facts[0]['where']);
            }

            public function test_a_file_of_the_files_area_is_left_alone(): void
            {
                $file = $this->fileAt(DirectFileAccess::FILES_AREA[0]);

                $this->assertSame([], $this->validator->collect($file));
            }

            public function test_the_waiting_list_gives_its_sites_without_comments_and_empty_lines(): void
            {
                $list = ParsedFile::fromCode(
                    base_path(DirectFileAccess::WAITING_LIST),
                    "# sites still to move\n\napp/Old.php fopen()\n",
                );

                $facts = $this->validator->collect($list);

                $this->assertSame([['kind' => 'listed', 'line' => 'app/Old.php fopen()', 'where' => 'app/Old.php fopen()']], $facts);
            }

            public function test_a_new_site_and_a_listed_site_the_code_no_longer_has_are_findings(): void
            {
                $facts = [
                    'app/New.php' => [['kind' => 'site', 'line' => 'app/New.php fopen()', 'where' => 'app/New.php:4 fopen(), use Files']],
                    'list' => [['kind' => 'listed', 'line' => 'app/Gone.php fopen()', 'where' => 'app/Gone.php fopen()']],
                ];

                $found = $this->validator->validate($facts);

                $this->assertSame([
                    '  new: app/New.php:4 fopen(), use Files',
                    '  gone: app/Gone.php fopen() is listed but no longer in the code; remove its line from '
                        .DirectFileAccess::WAITING_LIST,
                ], $found);
            }

            public function test_a_listed_site_that_the_code_still_has_is_no_finding(): void
            {
                $facts = [
                    'app/Old.php' => [['kind' => 'site', 'line' => 'app/Old.php fopen()', 'where' => 'app/Old.php:4 fopen(), use Files']],
                    'list' => [['kind' => 'listed', 'line' => 'app/Old.php fopen()', 'where' => 'app/Old.php fopen()']],
                ];

                $this->assertSame([], $this->validator->validate($facts));
            }

            private function fileAt(string $relative): ParsedFile
            {
                $fixture = (string) file_get_contents(base_path(self::FIXTURE));
                // The path ends the code, so each file is its own text and the scan cache parses it once.
                $code = "{$fixture}\n// {$relative}\n";

                return ParsedFile::fromCode(base_path($relative), $code);
            }
        };
    }
}
