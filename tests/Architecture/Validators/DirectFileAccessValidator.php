<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\DirectFileAccess;
use Tests\Architecture\Support\FileFunctionScan;
use Tests\Support\ScanCache\ParsedFile;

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
        return "Read, list, stat and write files through App\\Support\\Files\\Contracts\\FileService:\n";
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
}
