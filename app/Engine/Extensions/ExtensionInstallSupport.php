<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Exceptions\ExtensionInstallRefused;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\AppEnvironment;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Enums\ExtensionChange;
use App\Engine\Updates\Exceptions\UpdateRefused;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * Says whether this journal can install extensions: only one installed on one machine takes the request.
 */
final readonly class ExtensionInstallSupport
{
    public function __construct(
        private AppEnvironment $environment,
        #[Config('journal.updates.host_updater')]
        private bool $hasHostUpdater,
        private UpdateFolder $folder,
    ) {}

    /**
     * Why it cannot; none when it can.
     *
     * @return Option<string>
     */
    public function unsupportedReason(): Option
    {
        return match (true) {
            $this->environment->isDevelopment() => new Some(__('core.engine.extensions.install_refused.development')),
            ! $this->hasHostUpdater => new Some(__('core.engine.extensions.install_refused.cluster')),
            default => new None(),
        };
    }

    /**
     * Refuses a journal that cannot install extensions.
     */
    public function assertSupported(): void
    {
        foreach ($this->unsupportedReason() as $reason) {
            throw ExtensionInstallRefused::unsupported($reason);
        }
    }

    /**
     * Takes the one place for an install; refused on a journal that cannot install and while an update runs.
     */
    public function claimInstall(string $versionId): PendingExtensionChange
    {
        $this->assertSupported();
        $this->assertUpdaterFree();

        return $this->claimUpdater(ExtensionChange::Install, $versionId);
    }

    /**
     * Takes the one place for an approved change; refused while another one waits for the updater.
     */
    public function claimUpdater(ExtensionChange $type, string $targetId): PendingExtensionChange
    {
        $now = CarbonImmutable::now();

        return PendingExtensionChange::claim($type, $targetId, $this->folder->status(), $now);
    }

    /**
     * Refuses while an update runs.
     */
    public function assertUpdaterFree(): void
    {
        if ($this->folder->status()->isUpdating(CarbonImmutable::now())) {
            throw UpdateRefused::alreadyRunning();
        }
    }
}
