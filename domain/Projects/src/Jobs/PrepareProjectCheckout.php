<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Prepares an actor's checkout: a separate copy is cloned into its volume on a branch of its own, and the checkout is then
 * confirmed with the commit and branch it starts from.
 */
final class PrepareProjectCheckout extends StorageJob
{
    private const string BRANCH_PREFIX = 'journal';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->makeCopy(...),
            $this->confirmCheckout(...),
        ];
    }

    /**
     * Clones the source into the volume of a separate copy; a checkout of the project folder needs nothing here.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function makeCopy(Project $project, StorageOperation $operation): Option
    {
        $checkout = self::checkoutOf($project, $operation);

        if ($checkout->mode->is(FolderMode::SeparateCopy)) {
            $reservation = $project->getStorage($checkout->storage_id)->reservation(self::installationId());
            $volume = self::docker()->ensureVolume($reservation);
            $source = self::folderSources()->sourceOf($project->getStorage($checkout->source_id));

            self::gitRunner()->copy($source, $volume->name, self::branchOf($project, $checkout));
        }

        return None::create();
    }

    /**
     * Reads where the checkout starts and confirms it; a separate copy also gives the facts of its volume.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function confirmCheckout(Project $project, StorageOperation $operation): Option
    {
        $checkout = self::checkoutOf($project, $operation);
        $storage = $project->getStorage($checkout->storage_id);
        $start = self::gitRunner()->read(self::folderSources()->sourceOf($storage));
        $data = ConfirmProjectCheckoutData::from(['commit' => $start->commit, 'branch' => $start->branch]);

        self::commands()->dispatch(new ConfirmProjectCheckoutCommand($project->id, $checkout->id, $operation->id, $checkout->generation, $data));

        if ($checkout->mode->is(FolderMode::ProjectFolder)) {
            return None::create();
        }

        $volume = self::docker()->inspectVolume($storage->location)->getOrThrow(VolumeRefused::gone($storage->location));

        return new Some(VolumeInspectionData::from($volume));
    }

    /**
     * The checkout the operation prepares.
     */
    private static function checkoutOf(Project $project, StorageOperation $operation): ProjectCheckout
    {
        return $project->getCheckoutsOfOperation($operation->id)->sole();
    }

    /**
     * The branch of a separate copy: journal, the project's number and the actor's name in small letters.
     */
    private static function branchOf(Project $project, ProjectCheckout $checkout): string
    {
        $names = Container::getInstance()->make(ActorNameReader::class)->namesOf([$checkout->actor_id]);
        $name = Str::slug($names[$checkout->actor_id] ?? $checkout->actor_id);

        return implode('/', [self::BRANCH_PREFIX, $project->number, $name]);
    }

    /**
     * The Docker that runs the agents.
     */
    private static function docker(): DockerService
    {
        return Container::getInstance()->make(DockerService::class);
    }

    /**
     * The class that runs Git on a folder or volume of the agents' Docker.
     */
    private static function gitRunner(): CheckoutGitRunner
    {
        return Container::getInstance()->make(CheckoutGitRunner::class);
    }

    /**
     * The class that gives where the agents' Docker finds a storage.
     */
    private static function folderSources(): FolderSourceResolver
    {
        return Container::getInstance()->make(FolderSourceResolver::class);
    }

    /**
     * The bus that confirms the checkout.
     */
    private static function commands(): CommandBus
    {
        return Container::getInstance()->make(CommandBus::class);
    }

    /**
     * The id of this installation.
     */
    private static function installationId(): string
    {
        return Container::getInstance()->make(InstallationId::class)->value();
    }
}
