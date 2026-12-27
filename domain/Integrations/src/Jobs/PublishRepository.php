<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\StartPushAttempt\StartPushAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Data\StartPushAttemptData;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Dto\PushAttempt;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Support\RepositoryCloner;
use Domain\Integrations\Support\RepositoryProjectReader;
use Domain\Integrations\Support\VersionControlFinder;
use Domain\Integrations\Support\WorkAccess;
use Illuminate\Bus\Queueable;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

/**
 * Makes the publication's repository at the service of its account, unless it is made already, and pushes the project's
 * files to it, on the worker for long jobs.
 */
#[Queue('long'), Connection('long')]
final class PublishRepository implements BusMessage, ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    /**
     * The length of the one-time token a push container requests its login with.
     */
    private const int TOKEN_LENGTH = 48;

    /**
     * How often the queue tries the publication before it gives up.
     */
    public int $tries = 3;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 1800;

    public function __construct(public readonly string $publicationId) {}

    /**
     * One publication runs at a time.
     */
    public function uniqueId(): string
    {
        return $this->publicationId;
    }

    /**
     * Goes on with the publication where it stands: makes the repository, then pushes.
     */
    public function handle(
        CommandBus $commands,
        VersionControlFinder $services,
        WorkAccess $access,
        RepositoryCloner $git,
        RepositoryProjectReader $projects,
    ): void {
        foreach (RepositoryPublication::findById($this->publicationId)->filter(self::isRunning(...)) as $publication) {
            try {
                $this->makeRepository($publication, $services, $access, $projects, $commands);

                $this->pushFiles($publication->refresh(), $git, $projects, $commands);
            } catch (DomainRefusal $refusal) {
                self::fail($publication, $refusal->getMessage(), $commands);
            }
        }
    }

    /**
     * Fails the publication the queue gave up on.
     */
    public function failed(): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $reason = __('integrations.publication.failed');

        foreach (RepositoryPublication::findById($this->publicationId)->filter(self::isRunning(...)) as $publication) {
            self::fail($publication, $reason, $commands);
        }
    }

    /**
     * Makes the repository with the account's key, unless an earlier try made it or the project can no longer be
     * published.
     */
    private function makeRepository(
        RepositoryPublication $publication,
        VersionControlFinder $services,
        WorkAccess $access,
        RepositoryProjectReader $projects,
        CommandBus $commands,
    ): void {
        if ($publication->repository->isDefined()) {
            return;
        }

        if (! $projects->findOrFail($publication->project_id)->isPublishable()) {
            throw RepositoryPublicationRefused::notPublishable();
        }

        $permit = $access->permitForPublication($publication);
        $isPrivate = $publication->visibility->isPrivate();
        $service = $services->creatorAt($permit->provider);
        $repository = $service->createRepository($permit, $publication->name, $isPrivate);
        $data = UpdateRepositoryPublicationData::made($repository);

        $commands->dispatch(new UpdateRepositoryPublicationCommand($publication->id, $data));
    }

    /**
     * Pushes the project's volume to the repository and ends the publication with what came of it.
     */
    private function pushFiles(
        RepositoryPublication $publication,
        RepositoryCloner $git,
        RepositoryProjectReader $projects,
        CommandBus $commands,
    ): void {
        $refusal = RepositoryPublicationRefused::notPublishable();
        $project = $projects->findOrFail($publication->project_id);
        $volume = $project->repositoryVolume()->getOrThrow($refusal);
        $exitCode = $this->runAttempt($publication, $volume, $git, $commands);

        if ($exitCode === 0) {
            $publication->refresh();

            $git->followPushed($publication->account->repositoryHost(), $publication->repository->get(), $volume);
        }

        $data = self::outcomeOf($exitCode);

        $commands->dispatch(new UpdateRepositoryPublicationCommand($publication->id, $data));
    }

    /**
     * Runs one push, or reads the result of the push a crash left behind.
     */
    private function runAttempt(
        RepositoryPublication $publication,
        string $volume,
        RepositoryCloner $git,
        CommandBus $commands,
    ): int {
        foreach (self::leftContainerOf($publication, $git) as $containerId) {
            return $git->resultOf($containerId);
        }

        $loginToken = Str::random(self::TOKEN_LENGTH);
        $data = StartPushAttemptData::new(hash('sha256', $loginToken));

        $commands->dispatch(new StartPushAttemptCommand($publication->id, $data));

        $publication->refresh();

        $attempt = new PushAttempt(
            $publication->containerName(),
            $publication->account->repositoryHost(),
            $publication->repository->get(),
            $volume,
            $loginToken,
        );

        return $git->resultOf($git->startPush($attempt));
    }

    /**
     * The container of the publication's current push, when one ran before a crash.
     *
     * @param  RepositoryPublication  $publication
     * @param  RepositoryCloner  $git
     * @return Option<string>
     */
    private static function leftContainerOf(RepositoryPublication $publication, RepositoryCloner $git): Option
    {
        if ($publication->attempt === 0) {
            return None::create();
        }

        return $git->findAttempt($publication->containerName());
    }

    /**
     * What the push's exit code says of the publication.
     */
    private static function outcomeOf(int $exitCode): UpdateRepositoryPublicationData
    {
        if ($exitCode === 0) {
            return UpdateRepositoryPublicationData::published();
        }

        return UpdateRepositoryPublicationData::failed(__('integrations.publication.push_failed'));
    }

    /**
     * Ends the publication with why it failed.
     */
    private static function fail(RepositoryPublication $publication, string $reason, CommandBus $commands): void
    {
        $data = UpdateRepositoryPublicationData::failed($reason);

        $commands->dispatch(new UpdateRepositoryPublicationCommand($publication->id, $data));
    }

    /**
     * Whether the publication still goes on.
     */
    private static function isRunning(RepositoryPublication $publication): bool
    {
        return $publication->isRunning();
    }
}
