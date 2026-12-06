<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Symfony\Component\Process\Process;
use Tests\Support\ScanCache\DependentFileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements DependentFileScan<string> */
final class FrontendDeliveryScan implements DependentFileScan
{
    private const string SCANNER = 'tools/refactoring/frontend-delivery.ts';

    /** @var array<string, list<array{line: int, fault: string}>> */
    private array $findings;

    /** @param list<string> $files */
    public function __construct(private readonly array $files) {}

    public function key(): string
    {
        return 'frontend-delivery';
    }

    public function dependenciesOf(string $path): array
    {
        return [base_path(self::SCANNER)];
    }

    public function resultsIn(ParsedFile $file): array
    {
        $this->findings ??= $this->scan();

        return array_map(
            fn (array $finding) => $finding['line']."\t".$finding['fault'],
            $this->findings[$file->path],
        );
    }

    /** @return array<string, list<array{line: int, fault: string}>> */
    private function scan(): array
    {
        $process = new Process(['node', '--experimental-strip-types', self::SCANNER], base_path());
        $process->setInput(json_encode($this->files, JSON_THROW_ON_ERROR));
        $process->mustRun();

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }
}
