<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\DriverImageVersion;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Settings\Contracts\InstallationId;

/**
 * Finds a provider's earlier image the journal can go on with: the same driver version and the same contract. One
 * that cannot be told to be so does not fit.
 */
final readonly class FittingImageFinder
{
    /**
     * The most earlier images looked at.
     */
    private const int LOOKED_AT_LIMIT = 5;

    public function __construct(
        private DockerService $docker,
        private ProviderImageDescriber $describer,
        private DriverImageVersion $versions,
        private InstallationId $installation,
    ) {}

    /**
     * The newest earlier image of the provider that fits; none when no image does.
     *
     * @param  AccountProvider  $provider
     * @return Option<DriverImage>
     */
    public function findFor(AccountProvider $provider): Option
    {
        $definition = $this->describer->definition($provider);
        $machine = $this->docker->imageMachine();
        $installation = $this->installation->value();

        $earlier = DriverImage::query()
            ->buildsOf($installation, $machine->id, $machine->platform(), $definition->name)
            ->lastUsedFirst()
            ->limit(self::LOOKED_AT_LIMIT)
            ->get();

        foreach ($earlier as $image) {
            foreach ($this->docker->inspectImage($image->private_tag) as $found) {
                if ($image->image_digest->select($found->id)->isDefined() && $this->fits($provider, $found->id)) {
                    return new Some($image);
                }
            }
        }

        return new None();
    }

    /**
     * Whether the image with the digest has the contract and the driver version the journal asks of the provider now.
     */
    public function fits(AccountProvider $provider, string $digest): bool
    {
        $contract = $this->describer->contractOf($provider);
        $found = $this->docker->inspectImage($digest);

        $labelled = $found->flatMap(
            static fn (ImageInspection $image): Option => $image->label(ProviderImageDescriber::CONTRACT_LABEL),
        );

        if ($labelled->select($contract)->isEmpty()) {
            return false;
        }

        $machine = $this->docker->imageMachine();

        $receipt = DriverImageData::from([
            'providerDigest' => $digest,
            'machine' => $machine->id,
            'platform' => $machine->platform(),
            'imageDigest' => $digest,
        ]);

        return $this->versions->hasVersion($provider, $receipt, $this->describer->versionOf($provider));
    }
}
