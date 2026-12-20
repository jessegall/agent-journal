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
use Domain\Integrations\Support\GithubClient;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\RepositoryCloner;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Bus\Queueable;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

/**
 * Makes the publication's repository on GitHub, unless it is made already, and pushes the project's files to it.
 */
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
        GithubClient $github,
        IntegrationSecretReader $credentials,
        RepositoryCloner $git,
        ProjectsApi $projects,
    ): void {
        foreach (RepositoryPublication::findById($this->publicationId)->filter(self::isRunning(...)) as $publication) {
            try {
                $this->makeRepository($publication, $github, $credentials, $projects, $commands);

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
     * Makes the repository with the account's token, unless an earlier try made it or the project can no longer be
     * published.
     */
    private function makeRepository(
        RepositoryPublication $publication,
        GithubClient $github,
        IntegrationSecretReader $credentials,
        ProjectsApi $projects,
        CommandBus $commands,
    ): void {
        if ($publication->repository->isDefined()) {
            return;
        }

        if (! self::projectOf($publication, $projects)->isPublishable()) {
            throw RepositoryPublicationRefused::notPublishable();
        }

        $account = $publication->account;
        $token = $credentials->open($account->githubReference(), $account->secretOwner());
        $isPrivate = $publication->visibility->isPrivate();
        $repository = $github->createRepository($token, $publication->name, $isPrivate);
        $data = UpdateRepositoryPublicationData::made($repository);

        $commands->dispatch(new UpdateRepositoryPublicationCommand($publication->id, $data));
    }

    /**
     * Pushes the project's volume to the repository and ends the publication with what came of it.
     */
    private function pushFiles(
        RepositoryPublication $publication,
        RepositoryCloner $git,
        ProjectsApi $projects,
        CommandBus $commands,
    ): void {
        $refusal = RepositoryPublicationRefused::notPublishable();
        $volume = self::projectOf($publication, $projects)->repositoryVolume()->getOrThrow($refusal);
        $exitCode = $this->runAttempt($publication, $volume, $git, $commands);

        if ($exitCode === 0) {
            $git->followPushed($publication->refresh()->repository->get(), $volume);
        }

        $data = self::outcomeOf($exitCode);

        $commands->dispatch(new UpdateRepositoryPublicationCommand($publication->id, $data));
    }

    /**
     * The project the publication is of, with its repository.
     */
    private static function projectOf(RepositoryPublication $publication, ProjectsApi $projects): ProjectContract
    {
        return $projects->findMany(ProjectFilters::all()->withRepository()->only($publication->project_id))->sole();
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

        $repository = $publication->repository->get();
        $attempt = new PushAttempt($publication->containerName(), $repository, $volume, $loginToken);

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
