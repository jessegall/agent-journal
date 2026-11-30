<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

/**
 * The two digests of a module's exact contents that an approval names: its manifest's bytes, and its code (the
 * files of its src and scripts folders); a data-only module's code digest is the digest of no files.
 */
final readonly class ModuleDigests
{
    public function __construct(public string $manifest, public string $code) {}

    /**
     * @param  array{manifest: string, code: string}  $snapshot
     */
    public static function fromSnapshot(array $snapshot): self
    {
        return new self($snapshot['manifest'], $snapshot['code']);
    }

    /**
     * @return array{manifest: string, code: string}
     */
    public function snapshot(): array
    {
        return [
            'manifest' => $this->manifest,
            'code' => $this->code,
        ];
    }
}
