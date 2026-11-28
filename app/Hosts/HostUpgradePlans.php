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
        if (! $host->carriesOut(HostInstructionType::Upgrade)) {
            throw HostUpgradeRefused::forNoUpgrade($host->id);
        }

        if ($host->arrangement->isContained()) {
            throw HostUpgradeRefused::forContained($host->id);
        }

        if ($host->release === null) {
            throw HostUpgradeRefused::forUnknownRelease($host->id);
        }

        if ($host->release === $release) {
            throw HostUpgradeRefused::forCurrentRelease($host->id, $release);
        }

        if ($host->link_failure !== null || $host->failing_since !== null) {
            throw HostUpgradeRefused::forUnreachable($host->id);
        }

        $published = $this->releases->hasCompatibleRelease() ? $this->releases->current()->version : '';

        if ($release !== $published) {
            throw HostUpgradeRefused::forOtherRelease($release, $published);
        }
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
