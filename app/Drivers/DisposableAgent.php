<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Contracts\DisposableDriver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\DisposableAgents\DisposableAgentSettings;
use App\Engine\Drivers\DisposableAgents\DisposableAttemptLog;
use App\Engine\Drivers\DisposableAgents\DisposableUsageRecorder;
use App\Engine\Drivers\DisposableAgents\PromptAnswer;
use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Drivers\Enums\PromptFailure;
use App\Engine\Drivers\Exceptions\DisposableAgentRefused;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\Dto\SourceImage;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Runs a provider's driver in a container of its own for one reply, with only the prompt in its context.
 */
final readonly class DisposableAgent implements Contracts\DisposableAgent, TemporaryFolderSource
{
    /**
     * How the names of its containers and their folders start.
     */
    private const string NAME_PREFIX = 'journal-disposable-';

    /**
     * How many accounts it tries for one reply.
     */
    private const int ACCOUNTS_LIMIT = 2;

    /**
     * How long, in seconds, the driver may take.
     */
    private const int SECONDS_LIMIT = 30;

    /**
     * How long, in seconds, all tries may take together, within the 80 of the job that starts them.
     */
    private const int ALL_SECONDS_LIMIT = 70;

    /**
     * Runs the words after it with the file named first as their input.
     */
    private const string RUN_COMMAND = 'exec "$@" < "$0"';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private DriverImageResolver $images,
        private LoginFileWriter $logins,
        private SignInLender $signIns,
        private DisposableAgentSettings $settings,
        private DriverRegistry $drivers,
        private DisposableAttemptLog $attempts,
        private DisposableUsageRecorder $usage,
        private Filesystem $files,
        private LoggerInterface $log,
        private CommandBus $commands,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        return [TemporaryFolder::in($this->sharedRoot)->startingWith(self::NAME_PREFIX)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ask(
        string $prompt,
        string $reply,
        Option $requestKey = new None(),
        Option $userId = new None(),
    ): Option {
        $key = $requestKey->getOrCall(static fn (): string => (string) Str::ulid());

        if ($this->attempts->mayBeAnswered($key)) {
            return new None();
        }

        return $this->firstReply($key, $prompt, $reply, $userId);
    }

    /**
     * The reply of the first account that gives one within the time of all tries; none when no account does, or when
     * Docker fails.
     *
     * @template TReply of Reply
     *
     * @param  string  $key
     * @param  string  $prompt
     * @param  class-string<TReply>  $reply
     * @param  Option<string>  $userId
     * @return Option<TReply>
     */
    private function firstReply(
        string $key,
        string $prompt,
        string $reply,
        Option $userId = new None(),
    ): Option {
        $lastStart = CarbonImmutable::now()->addSeconds(self::ALL_SECONDS_LIMIT - self::SECONDS_LIMIT);
        $triedIds = $this->attempts->triedAccountIds($key);

        foreach ($this->accountsExcept($triedIds, $userId) as $index => $account) {
            if (CarbonImmutable::now()->isAfter($lastStart)) {
                break;
            }

            // Before the try is noted, as one whose image another worker builds is made again later.
            $image = $this->images->providerImage($account->provider);

            foreach ($this->attempts->start($key, count($triedIds) + $index + 1, $account->id) as $attemptId) {
                $signInDigest = $this->logins->lentDigestOf($account->id);
                $outcome = $this->outcomeOn($account, $attemptId, $image, $prompt, $reply::schema());
                $given = $outcome->values->flatMap($reply::ofValues(...));

                $checked = $this->checked($outcome, $given->isDefined());

                $this->settle($account, $attemptId, $checked, $signInDigest);

                if ($given->isDefined() || $outcome->failure->isSameAs(new Some(PromptFailure::ContainerFailed))) {
                    return $given;
                }
            }
        }

        return new None();
    }

    /**
     * The accounts to try for the user, without those tried before.
     *
     * @param  list<string>  $triedIds
     * @param  Option<string>  $userId
     * @return Collection<int, Account>
     *
     * @throws DisposableAgentRefused when no account that may be used can answer
     */
    private function accountsExcept(array $triedIds, Option $userId = new None()): Collection
    {
        $accounts = $this->answeringAccounts($userId);

        if ($accounts->isEmpty()) {
            throw DisposableAgentRefused::noAccount();
        }

        return $accounts
            ->reject(static fn (Account $account): bool => in_array($account->id, $triedIds, true))
            ->take(max(0, self::ACCOUNTS_LIMIT - count($triedIds)))
            ->values();
    }

    /**
     * The accounts with a sign-in that is not refused and something left of their limits that may be used for the user: the one of the setting
     * first, then the user's own, and the others newest first.
     *
     * @param  Option<string>  $userId
     * @return Collection<int, Account>
     */
    private function answeringAccounts(Option $userId = new None()): Collection
    {
        $preferredId = $this->settings->accountId();

        return Account::query()->openToUser($userId)->newestFirst()->get()
            ->reject(static fn (Account $account): bool => $account->isUsedUp())
            ->filter(static fn (Account $account): bool => $account->sign_in_refused_at->isEmpty())
            ->filter(fn (Account $account): bool => $this->drivers->disposableFor($account->provider)->isDefined())
            ->filter(fn (Account $account): bool => $this->signIns->canSignIn($account->id, $account->provider))
            ->sortByDesc(static fn (Account $account): array => [
                $account->id === $preferredId,
                $userId->isSameAs(new Some($account->owner_actor_id)),
            ]);
    }

    /**
     * What the account's driver answered the prompt within the time, in a container named after the try.
     *
     * @param  Account  $account
     * @param  string  $attemptId
     * @param  SourceImage  $image
     * @param  string  $prompt
     * @param  array<string, mixed>  $schema
     * @return PromptAnswer
     */
    private function outcomeOn(
        Account $account,
        string $attemptId,
        SourceImage $image,
        string $prompt,
        array $schema,
    ): PromptAnswer {
        $driver = $this->drivers->disposableFor($account->provider)->get();
        $name = self::NAME_PREFIX.Str::lower($attemptId);
        $folder = "{$this->sharedRoot}/{$name}";

        try {
            $this->writePrompt($folder, $prompt, $schema);
            $this->writeSettings($folder, $driver, $account->provider);

            $lending = $this->signIns->lend($folder, Mount::PROMPT_FOLDER, $account->id, $account->provider);
            $start = $this->startOf($account, $image, $name, $folder, $driver, $schema, $lending);
            $result = $this->containers->run(new ShortLivedContainer($start, self::SECONDS_LIMIT));
        } catch (HttpClientException $failure) {
            // Docker may have started it all the same, so what it cost and answered stays unknown.
            report($failure);

            return PromptAnswer::failed(PromptFailure::ContainerFailed);
        } finally {
            $this->files->deleteDirectory($folder);
        }

        $outcome = $driver->outcomeOf($result->output);

        // A driver that was refused also ends with an error, and why it did is what counts.
        if ($outcome->failure->isSameAs(new Some(PromptFailure::SignInRefused))) {
            return $outcome;
        }

        return match (true) {
            $result->exitCode->isEmpty() => $outcome->withoutAnswer(PromptFailure::TimedOut),
            ! $result->hasExitedWith(0) => $outcome->withoutAnswer(PromptFailure::Failed),
            default => $outcome,
        };
    }

    /**
     * The outcome without its answer when the reply class did not take it.
     */
    private function checked(PromptAnswer $outcome, bool $isTaken): PromptAnswer
    {
        if ($isTaken || $outcome->values->isEmpty()) {
            return $outcome;
        }

        return $outcome->withoutAnswer(PromptFailure::InvalidAnswer);
    }

    /**
     * Keeps what came of the try and counts its tokens, also when nobody can use the answer.
     *
     * @param  Account  $account
     * @param  string  $attemptId
     * @param  PromptAnswer  $outcome
     * @param  Option<string>  $signInDigest
     * @return void
     */
    private function settle(
        Account $account,
        string $attemptId,
        PromptAnswer $outcome,
        Option $signInDigest = new None(),
    ): void {
        if ($outcome->failure->isSameAs(new Some(PromptFailure::ContainerFailed))) {
            return;
        }

        $this->attempts->settle($attemptId, $outcome);

        ($this->usage)();

        if ($outcome->failure->isSameAs(new Some(PromptFailure::SignInRefused))) {
            $this->commands->dispatch(new RecordRefusedSignInCommand($account->id, $signInDigest));
        }

        foreach ($outcome->failure as $failure) {
            $this->log->warning('A disposable agent gave no reply.', [
                'provider' => $account->provider->key(),
                'account' => $account->id,
                'attempt' => $attemptId,
                'reason' => $failure->value,
                RecordSystemLogEntryData::COULD_NOT_WORK => true,
            ]);
        }
    }

    /**
     * Writes the prompt with the schema of its reply and the instruction.
     *
     * @param  string  $folder
     * @param  string  $prompt
     * @param  array<string, mixed>  $schema
     */
    private function writePrompt(string $folder, string $prompt, array $schema): void
    {
        $input = self::jsonOf([
            'prompt' => $prompt,
            'reply_schema' => $schema,
        ]);

        $this->files->ensureDirectoryExists($folder);

        $this->files->put("{$folder}/prompt.json", $input);
        $this->files->put("{$folder}/schema.json", self::jsonOf($schema));
        $this->files->put("{$folder}/instruction.md", self::replyPrompt());
    }

    /**
     * Writes the folder with the settings of the driver, which stays empty for one that has none.
     */
    private function writeSettings(string $folder, DisposableDriver $driver, AccountProvider $provider): void
    {
        $this->files->ensureDirectoryExists("{$folder}/settings");

        foreach ($driver->settingsFiles($this->settings->effortFor($provider)) as $name => $text) {
            $this->files->put("{$folder}/settings/{$name}", $text);
        }
    }

    /**
     * The container of the driver: the prompt, the account's login and the folder with its settings, and nothing else.
     *
     * @param  Account  $account
     * @param  SourceImage  $image
     * @param  string  $name
     * @param  string  $folder
     * @param  DisposableDriver  $driver
     * @param  array<string, mixed>  $schema
     * @param  list<string>  $lending  the words that run the driver with a lent sign-in; none without one
     * @return ContainerStart
     */
    private function startOf(
        Account $account,
        SourceImage $image,
        string $name,
        string $folder,
        DisposableDriver $driver,
        array $schema,
        array $lending,
    ): ContainerStart {
        $provider = $account->provider;
        $promptPath = Mount::PROMPT_FOLDER.'/prompt.json';
        $settingsFolder = $driver->settingsFolder();
        $model = $this->settings->modelFor($provider);
        $effort = $this->settings->effortFor($provider);
        $command = $driver->command($model, $effort, self::replyPrompt(), self::jsonOf($schema));
        $run = ['sh', '-c', self::RUN_COMMAND, $promptPath, ...$command];

        $mounts = [
            Mount::readOnly($folder, Mount::PROMPT_FOLDER),
            Mount::readOnly("{$folder}/settings", $settingsFolder),
        ];

        if (! $provider->signIn()->lendsCopy()) {
            $loginPath = $this->logins->loginPathOf($account->id, $provider);

            $mounts[] = Mount::readOnly($loginPath, $provider->signIn()->loginFilePathInContainer());
        }

        $start = new ContainerStart(
            image: $image->digest,
            name: $name,
            command: [...$lending, ...$run],
            mounts: $mounts,
            workingFolder: new Some('/tmp'),
        );

        return $this->signIns->roomIn($start, $provider)->withPurpose(ContainerPurpose::Driver);
    }

    /**
     * The values as JSON.
     *
     * @param  array<string, mixed>  $values
     * @return string
     */
    private static function jsonOf(array $values): string
    {
        return json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * The one line the driver is given beside the prompt.
     */
    private static function replyPrompt(): string
    {
        return __('core.prompts.disposable_agent');
    }
}
