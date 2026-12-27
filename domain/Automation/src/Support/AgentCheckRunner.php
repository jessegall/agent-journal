<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationOptionData;
use Domain\Automation\Contracts\CheckAddresses;
use Domain\Automation\Contracts\CheckRunner;
use Domain\Automation\Contracts\CheckSecrets;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\CheckStatus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\HttpClientException;
use Override;

/**
 * Runs a check as an agent would run it: in a container of its own on the image of the agent, with what its profile may
 * reach and the secrets it can use. The container and its files are gone once the check ended.
 */
final readonly class AgentCheckRunner implements CheckRunner, TemporaryFolderSource
{
    /**
     * The most agents offered to choose from.
     */
    private const int CHOICES_LIMIT = 50;

    public function __construct(
        private AgentsApi $agents,
        private ActorResolver $actors,
        private ActorDriverReader $drivers,
        private AgentImageResolver $images,
        private ShortLivedContainerRunner $containers,
        private Filesystem $files,
        private Journal $journal,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        $folder = TemporaryFolder::in($this->sharedRoot)->startingWith(BoundedCheck::NAME_PREFIX);

        return [$folder->keptFor(BoundedCheck::SECRETS_SECONDS_LIMIT)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function serves(RecordReference $target): bool
    {
        return $target->isOf(Agent::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Actor $actor, RecordReference $target): bool
    {
        return $this->agentFor($actor, $target)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameOf(RecordReference $target): Option
    {
        return $this->agentNamed($target->id)->map(static fn (AgentContract $agent): string => $agent->name);
    }

    /**
     * {@inheritDoc}
     *
     * @return list<CreationOptionData>
     */
    #[Override]
    public function choices(Actor $actor, RecordReference $home): array
    {
        $agents = $this->ownerIdOf($actor)
            ->map(static fn (string $ownerId): AgentFilters => AgentFilters::mainOf($ownerId)
                ->listed()
                ->undismissed()
                ->limit(self::CHOICES_LIMIT))
            ->map(fn (AgentFilters $filters): array => $this->agents->findMany($filters)->all())
            ->getOrElse([]);

        $choices = [];

        foreach ($agents as $agent) {
            $target = RecordReference::to(Agent::class, $agent->id);

            $choices[] = CreationOptionData::from([
                'value' => $target->toText(),
                'label' => $agent->name,
            ]);
        }

        return $choices;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownChoice(Actor $actor, RecordReference $home): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(Actor $actor, RecordReference $target, string $command): CheckResultData
    {
        $agent = $this->agentFor($actor, $target)->getOrThrow(new AuthorizationException());
        $runner = $this->actors->actorOf($agent->actorId);
        $script = new CheckScript($command, $this->tokensIn($command));
        $values = $this->secretsFor($agent->actorId, $script->secretIds());

        if (count($values) < count($script->secretIds())) {
            return CheckResultData::from([
                'status' => CheckStatus::CouldNotRun,
                'reason' => __('automation.check.reason.secret_missing'),
            ]);
        }

        foreach ($this->drivers->providerOf($runner) as $provider) {
            return $this->resultIn($runner, $provider, $script, $values);
        }

        return self::notStarted();
    }

    /**
     * How the script ended in a container of the agent's image, with its files in a folder that is removed after it.
     *
     * @param  Actor  $agent
     * @param  AccountProvider  $provider
     * @param  CheckScript  $script
     * @param  array<string, string>  $values
     * @return CheckResultData
     */
    private function resultIn(
        Actor $agent,
        AccountProvider $provider,
        CheckScript $script,
        array $values,
    ): CheckResultData {
        $name = BoundedCheck::containerName();
        $folder = "{$this->sharedRoot}/{$name}";

        if ($values !== [] && ! $this->files->isWritable($this->sharedRoot)) {
            return CheckResultData::from([
                'status' => CheckStatus::CouldNotRun,
                'reason' => __('automation.check.reason.secret_unsaved'),
            ]);
        }

        try {
            $image = $this->images->resolve($agent, $provider)->imageDigest;

            $this->writeSecrets($folder, $values);

            $start = $this->startOf($agent, $image, $name, $script, self::mountsOf($folder, $values));
            $result = $this->containers->run(new ShortLivedContainer($start, BoundedCheck::SECONDS + 10));
        } catch (StartNotReady) {
            return CheckResultData::from(['status' => CheckStatus::Waiting]);
        } catch (DomainRefusal $refusal) {
            return CheckResultData::from([
                'status' => CheckStatus::CouldNotRun,
                'reason' => $refusal->getMessage(),
            ]);
        } catch (HttpClientException $failure) {
            report($failure);

            return self::notStarted();
        } finally {
            $this->files->deleteDirectory($folder);
        }

        $output = $script->masked($result->output, $values);

        return $result->exitCode
            ->map(static fn (int $code): CheckResultData => BoundedCheck::resultOf($code, $output))
            ->getOrCall(static fn (): CheckResultData => CheckResultData::timedOut($output));
    }

    /**
     * The container of the check: only its secrets, the web and the open addresses.
     *
     * @param  Actor  $agent
     * @param  string  $image
     * @param  string  $name
     * @param  CheckScript  $script
     * @param  list<Mount>  $mounts
     * @return ContainerStart
     */
    private function startOf(
        Actor $agent,
        string $image,
        string $name,
        CheckScript $script,
        array $mounts,
    ): ContainerStart {
        $check = new BoundedCheck('"$0" 2>&1');

        $start = new ContainerStart(
            image: $image,
            name: $name,
            command: ['sh', '-c', $check->line(), $script->source()],
            environment: new EnvironmentVariableBag()->with('HOME', '/tmp'),
            mounts: $mounts,
            workingFolder: new Some('/tmp'),
            limit: new Some(ContainerLimit::of(1, 1)),
        );

        $addresses = $this->addressesFor($agent->actorId());

        if ($addresses === []) {
            return $start;
        }

        return $start->withAnnotation(ContainerStart::OPEN_ADDRESSES_ANNOTATION, implode(' ', $addresses));
    }

    /**
     * The folder with the secrets, for the script to read; none without a secret.
     *
     * @param  string  $folder
     * @param  array<string, string>  $values
     * @return list<Mount>
     */
    private static function mountsOf(string $folder, array $values): array
    {
        if ($values === []) {
            return [];
        }

        return [Mount::readOnly($folder, CheckScript::FOLDER)];
    }

    /**
     * Writes the secrets the script reads where only the journal and the container can read them; nothing without one.
     *
     * @param  string  $folder
     * @param  array<string, string>  $values
     */
    private function writeSecrets(string $folder, array $values): void
    {
        foreach ($values as $id => $value) {
            $this->files->ensureDirectoryExists("{$folder}/secrets");
            $this->files->put("{$folder}/secrets/{$id}", $value);
        }
    }

    /**
     * The agent, when the actor may run a command as it: the user who owns it, or an agent of the same user.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $target
     * @return Option<AgentContract>
     */
    private function agentFor(Actor $actor, RecordReference $target): Option
    {
        $agent = $this->agentNamed($target->id);

        return $this->ownerIdOf($actor)->flatMap(
            static fn (string $ownerId): Option => $agent->filter(self::isOwnedBy(?, $ownerId)),
        );
    }

    /**
     * Whether the agent belongs to the user.
     */
    private static function isOwnedBy(AgentContract $agent, string $ownerId): bool
    {
        return $agent->ownerActorId->select($ownerId)->isDefined();
    }

    /**
     * The agent with the id, or with the id it goes by as a member of a chat.
     *
     * @param  string  $id
     * @return Option<AgentContract>
     */
    private function agentNamed(string $id): Option
    {
        return $this->agents->findFirst(AgentFilters::all()->only($id))
            ->orElse($this->agents->findFirst(AgentFilters::forActors($id)));
    }

    /**
     * The user the actor works for: itself, or the owner of an agent; none for an agent nobody owns.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    private function ownerIdOf(Actor $actor): Option
    {
        return $this->agents->findFirst(AgentFilters::forActors($actor->actorId()))
            ->map(static fn (AgentContract $agent): Option => $agent->ownerActorId)
            ->getOrElse(new Some($actor->actorId()));
    }

    /**
     * What the agent may reach besides the web.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    private function addressesFor(string $agentId): array
    {
        $addresses = [];

        foreach ($this->journal->extensions()->implementing(CheckAddresses::class)->make() as $source) {
            $addresses = [...$addresses, ...$source->addressesFor($agentId)];
        }

        return array_values(array_unique($addresses));
    }

    /**
     * The tokens of secrets in the command, with the id of its secret.
     *
     * @param  string  $command
     * @return array<string, string>
     */
    private function tokensIn(string $command): array
    {
        $tokens = [];

        foreach ($this->journal->extensions()->implementing(CheckSecrets::class)->make() as $source) {
            $tokens = [...$tokens, ...$source->tokensIn($command)];
        }

        return $tokens;
    }

    /**
     * The values of the secrets the agent can use.
     *
     * @param  string  $agentId
     * @param  list<string>  $secretIds
     * @return array<string, string>
     */
    private function secretsFor(string $agentId, array $secretIds): array
    {
        $values = [];

        if ($secretIds === []) {
            return $values;
        }

        foreach ($this->journal->extensions()->implementing(CheckSecrets::class)->make() as $source) {
            $values = [...$values, ...$source->valuesFor($agentId, $secretIds)];
        }

        return $values;
    }

    /**
     * No container could be started.
     */
    private static function notStarted(): CheckResultData
    {
        return CheckResultData::from([
            'status' => CheckStatus::CouldNotRun,
            'reason' => __('automation.check.reason.cannot_start'),
        ]);
    }
}
