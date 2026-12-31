<?php

declare(strict_types=1);

namespace App\Drivers\Console;

use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\UsedImagePreparer;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\FittingImageFinder;
use App\Engine\Sessions\PreviousImageKeys;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * Makes every agent image an installation needs, which an install or an update waits for before it switches over.
 */
final class AgentImageMaker extends Command
{
    /**
     * The exit code for a database the release cannot work with yet, as its migrations have not run.
     */
    public const int DATABASE_NOT_READY = 3;

    /**
     * The exit code for an image that could not be made while no earlier one fits.
     */
    public const int NOT_MADE = 4;

    protected $signature = 'agent-images:ready {--check : Make nothing, only name what would still be made}';

    protected $description = 'Make the agent images that are missing';

    /**
     * Makes each provider's image and each image in use, or with the option only names those that are missing.
     */
    public function handle(
        AccountProviderRegistry $providers,
        DriverImageResolver $images,
        FittingImageFinder $fitting,
        PreviousImageKeys $previous,
        Journal $journal,
    ): int {
        $preparers = $journal->extensions()->implementing(UsedImagePreparer::class)->make();

        try {
            if ($this->option('check')) {
                return $this->check($providers, $images, $preparers);
            }

            foreach ($providers->all() as $provider) {
                if (! $this->make($provider, $images, $fitting, $previous)) {
                    return self::NOT_MADE;
                }
            }

            foreach ($preparers as $preparer) {
                $preparer->prepareImages();
            }
        } catch (QueryException $failure) {
            $this->error($failure->getMessage());

            return self::DATABASE_NOT_READY;
        } catch (
            ImageBuildFailed|LockedFileMismatch|DriverImagePreparing|ConnectionException|RequestException $failure
        ) {
            $this->error($failure->getMessage());

            return self::NOT_MADE;
        }

        return self::SUCCESS;
    }

    /**
     * Fails and names what would still be made when an image is missing.
     *
     * @param  AccountProviderRegistry  $providers
     * @param  DriverImageResolver  $images
     * @param  list<UsedImagePreparer>  $preparers
     * @return int
     */
    private function check(AccountProviderRegistry $providers, DriverImageResolver $images, array $preparers): int
    {
        $missing = [];

        foreach ($providers->all() as $provider) {
            if ($images->existingProviderImage($provider)->isEmpty()) {
                $missing[] = $provider->label();
            }
        }

        foreach ($preparers as $preparer) {
            $missing = [...$missing, ...$preparer->missingImages()];
        }

        foreach ($missing as $name) {
            $this->line(__('core.engine.agent_images.missing', ['name' => $name]));
        }

        if ($missing === []) {
            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    /**
     * Makes the provider's own image; when that fails, keeps an earlier image that fits in its place, and says no when
     * none does.
     */
    private function make(
        AccountProvider $provider,
        DriverImageResolver $images,
        FittingImageFinder $fitting,
        PreviousImageKeys $previous,
    ): bool {
        if ($images->hasOwnImage($provider)) {
            return true;
        }

        $name = $provider->label();

        $this->line(__('core.engine.agent_images.making', ['name' => $name]));

        try {
            $images->renewProviderImage($provider);
        } catch (ImageBuildFailed|LockedFileMismatch|ConnectionException|RequestException $failure) {
            $this->error($failure->getMessage());

            foreach ($fitting->findFor($provider) as $earlier) {
                $previous->keep($provider->key(), $images->ownKeyOf($provider), $earlier->content_key);

                $this->line(__('core.engine.agent_images.kept', ['name' => $name]));

                return true;
            }

            $this->error(__('core.engine.agent_images.not_made', ['name' => $name]));

            return false;
        }

        return true;
    }
}
