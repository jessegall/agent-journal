<?php

declare(strict_types=1);

namespace App\Hosts\Commands\ClaimHostInstructions;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Hosts\Commands\AllowHostImages\AllowHostImagesCommand;
use App\Hosts\Commands\BuildHostDriverImage\BuildHostDriverImageCommand;
use App\Hosts\Commands\ReserveHostDriverImages\ReserveHostDriverImagesCommand;
use App\Hosts\Contracts\HostDriverImages;
use App\Hosts\HostInstructionPlacement;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Values\HostInstructionClaim;
use App\Models\Hosts\HostInstruction;
use App\Models\Projects\Host;
use App\Models\Projects\HostDriverImage;
use App\Time\Contracts\ServerClock;
use Generator;
use Illuminate\Container\Attributes\Config;

/**
 * Marks the host's claimable instructions claimed and hands each over signed, after a contained host's driver images
 * were reserved, built and allowed as far as they can be; a host that speaks another protocol is told to update.
 */
#[AtomicChildren('The driver image instructions are reserved, sent and allowed in the claim that hands them over.')]
final readonly class ClaimHostInstructionsHandler implements CommandHandler
{
    public function __construct(
        private HostInstructionPlacement $placement,
        private ServerClock $clock,
        #[Config('journal.agents.idle_window_seconds')]
        private int $idleWindowSeconds,
        private HostDriverImages $driverImages,
    ) {}

    /**
     * @return Generator<int, ReserveHostDriverImagesCommand|BuildHostDriverImageCommand|AllowHostImagesCommand, mixed,
     *     HostInstructionClaim>
     */
    public function handle(ClaimHostInstructionsCommand $command): Generator
    {
        $host = $this->placement->orderingHost($command->hostId);

        yield from $this->buildDriverImagesOn($host);

        yield from $this->allowAgentImageOn($host);

        $now = $this->clock->now();
        $claimed = [];

        foreach (HostInstruction::findClaimable($host, $now, $command->limit) as $instruction) {
            $instruction->claim($now);
            $claimed[] = $instruction->claimedInstruction($host->signInstruction($instruction));
        }

        $retakeable = HostInstruction::resolveSecondsUntilRetakeable($host, $now);

        return new HostInstructionClaim(
            $claimed,
            $now->utc()->format('Y-m-d\\TH:i:s.v\\Z'),
            $retakeable,
            $this->idleWindowSeconds,
        );
    }

    /**
     * A contained host that builds images keeps one driver image per deployed recipe, and each one not built yet is
     * sent its build; a host building or holding them is sent nothing again.
     */
    /**
     * @return Generator<int, ReserveHostDriverImagesCommand|BuildHostDriverImageCommand, mixed, void>
     */
    private function buildDriverImagesOn(Host $host): Generator
    {
        if (! $host->arrangement->isContained() || ! $host->carriesOut(HostInstructionType::BuildImage)) {
            return;
        }

        yield new ReserveHostDriverImagesCommand($host->id);

        foreach (HostDriverImage::findPendingOn($host->id) as $image) {
            yield new BuildHostDriverImageCommand($host->id, $image->id);
        }
    }

    /**
     * A contained host is ordered to allow the agent image and its built driver images whenever the images it last
     * allowed are other ones, as after its restart, a new agent image or a newly built driver image.
     */
    /**
     * @return Generator<int, AllowHostImagesCommand, mixed, void>
     */
    private function allowAgentImageOn(Host $host): Generator
    {
        $isStale = $host->arrangement->isContained()
            && $host->carriesOut(HostInstructionType::AllowImages)
            && $this->driverImages->needsAllowSet($host);

        if ($isStale) {
            yield new AllowHostImagesCommand($host->id, $this->driverImages->allowSetOf($host));
        }
    }
}
