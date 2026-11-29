<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Values\ModuleDigests;
use App\Connections\Integrations\Values\ModuleOrigin;

/**
 * What one installation of a module recorded: its key, where it came from at which revision, its two digests, the
 * release folder it was published to, and the release it replaced, kept for a rollback.
 */
final readonly class ModuleInstallReceipt
{
    public function __construct(
        public string $key,
        public ModuleOrigin $origin,
        public ModuleOrigin $codeOrigin,
        public ModuleDigests $digests,
        public string $release,
        public string $replacedRelease,
        public string $installedAt,
    ) {}

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public static function fromSnapshot(array $snapshot): self
    {
        return new self(
            $snapshot['key'],
            ModuleOrigin::fromSnapshot($snapshot['origin']),
            ModuleOrigin::fromSnapshot($snapshot['codeOrigin']),
            ModuleDigests::fromSnapshot($snapshot['digests']),
            $snapshot['release'],
            $snapshot['replacedRelease'],
            $snapshot['installedAt'],
        );
    }

    public function isSameContentAs(self $other): bool
    {
        return $this->origin->location === $other->origin->location && $this->digests == $other->digests;
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'key' => $this->key,
            'origin' => $this->origin->snapshot(),
            'codeOrigin' => $this->codeOrigin->snapshot(),
            'digests' => $this->digests->snapshot(),
            'release' => $this->release,
            'replacedRelease' => $this->replacedRelease,
            'installedAt' => $this->installedAt,
        ];
    }
}
