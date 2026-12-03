<?php

declare(strict_types=1);

namespace App\Shell\Dtos;

use App\Shell\Data\ExitPolicy;
use App\Shell\Data\OutputContract;
use App\Shell\Data\ReaderDefinition;
use App\Support\ProjectCode;
use Spatie\LaravelData\Dto;

/**
 * A reader Core ships for one tool, bound to the version its samples came from: the core rule it approves, where that
 * version is read, the invocation it reads, its reader, its output contract and its exit map; the samples sit in
 * Rules/BuiltIn/Proofs/<tool>/<version>.
 */
final class ShippedReader extends Dto
{
    public function __construct(
        public readonly string $tool,
        public readonly string $operation,
        public readonly string $version,
        public readonly string $versionSource,
        public readonly string $invocation,
        public readonly ReaderDefinition $reader,
        public readonly OutputContract $contract,
        public readonly ExitPolicy $exits,
    ) {}

    public function proofFolder(): string
    {
        return dirname(__DIR__)."/Rules/BuiltIn/Proofs/{$this->tool}/{$this->version}";
    }

    /**
     * The samples its manifest lists, in order.
     *
     * @return list<ProofSample>
     */
    public function samples(): array
    {
        return ProofManifest::from(
            json_decode($this->proofFile('manifest.json'), true, 512, JSON_THROW_ON_ERROR),
        )->samples();
    }

    /**
     * The bytes a sample's run printed.
     */
    public function outputOf(ProofSample $sample): string
    {
        return $this->proofFile($sample->file);
    }

    /**
     * A file of the shipped proof folder, part of the project's code and read once per process.
     */
    private function proofFile(string $name): string
    {
        $code = ProjectCode::ofProcess();

        $projectPath = $code->projectPathOf("{$this->proofFolder()}/{$name}");

        return $code->file($projectPath);
    }
}
