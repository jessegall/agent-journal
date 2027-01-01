<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\RunRange;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Projects\Contracts\CheckoutSourceFormat;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Str;

/**
 * Takes the exact copy of a project's own checkout a check reads, through the agents' Docker without a network, into a
 * folder of the private snapshot volume of its own.
 */
final readonly class CheckoutSnapshotter
{
    private const string IMAGE = 'journal-plugin-snapshot';

    private const string DOCKERFILE = 'domain/Plugins/resources/snapshot/Dockerfile';

    /**
     * The volume that keeps every snapshot, out of every agent's reach.
     */
    public const string VOLUME = 'journal-plugin-snapshots';

    private const int SECONDS_LIMIT = 300;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private ProjectsApi $projects,
        private AccountProviderRegistry $providers,
        private CheckoutSourceFormat $sources,
    ) {}

    /**
     * The snapshot of the checkout, with the settings of the checker when there is a file for them; refused when it is not
     * the project's own.
     *
     * @param  string  $projectId
     * @param  string  $checkoutId
     * @param  RunRange  $range
     * @param  Option<string>  $settingsFile
     * @return CheckoutSnapshot
     */
    public function snapshotOf(
        string $projectId,
        string $checkoutId,
        RunRange $range,
        Option $settingsFile = new None(),
    ): CheckoutSnapshot {
        $holder = ProjectFilters::holdingCheckout($checkoutId)->only($projectId);
        $found = $this->projects->findMany($holder, $this->sources)->first();
        $source = Option::fromValue($found)->getOrThrow(PluginRefused::checkoutElsewhere());

        $environment = new EnvironmentVariableBag();

        foreach ($settingsFile as $file) {
            $environment = $environment->with('SETTINGS_FILE', $file);
        }

        foreach ($range->values() as $name => $value) {
            $environment = $environment->with($name, $value);
        }

        return $this->taken($source, strtolower((string) Str::ulid()), $environment);
    }

    /**
     * The snapshot the container took of the source into the folder, with the values the script reads.
     */
    private function taken(MountSource $source, string $folder, EnvironmentVariableBag $values): CheckoutSnapshot
    {
        $environment = $values
            ->with('FOLDER', '/folder')
            ->with('TARGET', "/snapshots/{$folder}")
            ->with('PRIVATE_FILES', implode("\n", $this->providers->privateFiles()));

        $mounts = [$source->readOnlyAt('/folder'), MountSource::of(self::VOLUME)->mountAt('/snapshots', false)];
        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts)->withoutNetwork();
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);
        $result = $this->containers->run($container);

        if ($result->hasExitedWith(0)) {
            return CheckoutSnapshot::fromPrinted($folder, $result->output);
        }

        return CheckoutSnapshot::unavailable($folder);
    }
}
