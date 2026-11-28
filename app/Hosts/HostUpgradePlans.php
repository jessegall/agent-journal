<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Connections\PublishedReleases;
use App\Files\Contracts\Files;
use App\Hosts\Exceptions\HostUpgradeRefused;
use App\Hosts\Protocol\HostInstructions;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\Payloads\HostUpgradePlanPayload;
use App\Models\Projects\Host;
use App\Values\HostInstructionSource;

/**
 * The one way the journal signs a host upgrade: the published release's manifest and signature, read as a pair by
 * its version, with the drivers to seal, made into the host's upgrade instruction.
 */
final readonly class HostUpgradePlans
{
    public function __construct(
        private HostInstructions $instructions,
        private PublishedReleases $releases,
        private Files $files,
        private DriverInstallList $drivers,
    ) {}

    /**
     * Refuses a host that cannot take this release now: one that carries out no upgrade, runs the journal's own
     * image, has not named its release or runs it already, fails to reach the journal, or a release that is not the
     * compatible published one.
     *
     * @throws HostUpgradeRefused
     */
    public function assertCanUpgrade(Host $host, string $release): void
    {
        $refusal = $this->refusalFor($host, $release);

        if ($refusal !== null) {
            throw $refusal;
        }
    }

    /**
     * Whether the host can take the release now and runs no work, so an upgrade placed on it would interrupt nothing.
     */
    public function canUpgradeIdle(Host $host, string $release): bool
    {
        return $this->refusalFor($host, $release) === null && $host->isIdleForUpgrade();
    }

    private function refusalFor(Host $host, string $release): HostUpgradeRefused|null
    {
        $published = $this->releases->hasCompatibleRelease() ? $this->releases->current()->version : '';

        return match (true) {
            ! $host->carriesOut(HostInstructionType::Upgrade) => HostUpgradeRefused::forNoUpgrade($host->id),
            $host->arrangement->isContained() => HostUpgradeRefused::forContained($host->id),
            $host->release === null => HostUpgradeRefused::forUnknownRelease($host->id),
            $host->release === $release => HostUpgradeRefused::forCurrentRelease($host->id, $release),
            ! $host->isReachable() => HostUpgradeRefused::forUnreachable($host->id),
            $release !== $published => HostUpgradeRefused::forOtherRelease($release, $published),
            default => null,
        };
    }

    /**
     * Makes the host's signed upgrade instruction to the release and answers its id.
     */
    public function instruct(Host $host, string $release): string
    {
        $plan = HostUpgradePlanPayload::from([
            'version' => $release,
            'manifest' => $this->files->readNamed($this->releases->manifestPath($release)),
            'signature' => base64_encode($this->files->readNamed($this->releases->signaturePath($release))),
            'drivers' => $this->drivers->drivers()->toJson(),
        ]);

        $instruction = $this->instructions->upgrade($host->id, HostInstructionSource::fromJournal(), $plan);
        $host->instructionUpgrade($instruction->id);

        return $instruction->getKey();
    }
}
