<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

/**
 * Where an installed module came from: a GitHub repository at the commit its ref resolved to once, or a local folder,
 * whose revision is the digest of the contents that were snapshot.
 */
final readonly class ModuleOrigin
{
    private function __construct(public string $location, public string $revision, public bool $isGithub) {}

    public static function github(string $repository, string $commit): self
    {
        return new self($repository, $commit, true);
    }

    public static function localFolder(string $folder, ModuleDigests $digests): self
    {
        return new self($folder, hash('sha256', $digests->manifest.$digests->code), false);
    }

    /**
     * @param  array{location: string, revision: string, isGithub: bool}  $snapshot
     */
    public static function fromSnapshot(array $snapshot): self
    {
        return new self($snapshot['location'], $snapshot['revision'], $snapshot['isGithub']);
    }

    /**
     * @return array{location: string, revision: string, isGithub: bool}
     */
    public function snapshot(): array
    {
        return [
            'location' => $this->location,
            'revision' => $this->revision,
            'isGithub' => $this->isGithub,
        ];
    }
}
