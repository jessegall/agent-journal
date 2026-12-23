<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Support\Str;

/**
 * Takes the exact copy of a project's own checkout a check reads, through the agents' Docker without a network, into a
 * folder of the private snapshot volume of its own.
 */
final readonly class CheckoutSnapshotter
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-plugin-snapshot';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Plugins/resources/snapshot/Dockerfile';

    /**
     * The volume that keeps every snapshot, out of every agent's reach.
     */
    public const string VOLUME = 'journal-plugin-snapshots';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 300;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private ProjectsApi $projects,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * The snapshot of the checkout; refused when it is not the project's own.
     */
    public function snapshotOf(string $projectId, string $checkoutId): CheckoutSnapshot
    {
        $source = $this->projects->checkoutSourceOf($projectId, $checkoutId)->getOrCall(
            static fn (): never => throw PluginRefused::checkoutElsewhere(),
        );

        return $this->taken($source, strtolower((string) Str::ulid()));
    }

    /**
     * The snapshot the container took of the source into the folder.
     */
    private function taken(MountSource $source, string $folder): CheckoutSnapshot
    {
        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', '/folder')
            ->with('TARGET', "/snapshots/{$folder}")
            ->with('PRIVATE_FILES', implode("\n", $this->providers->privateFiles()));

        $result = $this->containers->resultWithoutNetwork(self::IMAGE, self::DOCKERFILE, $environment, [
            $source->readOnlyAt('/folder'),
            MountSource::of(self::VOLUME)->mountAt('/snapshots', false),
        ], self::SECONDS_LIMIT);

        if ($result->hasExitedWith(0)) {
            return CheckoutSnapshot::fromPrinted($folder, $result->output);
        }

        return CheckoutSnapshot::unavailable($folder);
    }
}
