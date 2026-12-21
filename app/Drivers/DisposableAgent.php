<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Contracts\DisposableDriver;
use App\Engine\Drivers\DisposableAgents\DisposableAgentSettings;
use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Runs a provider's driver in a container of its own for one reply, with only the prompt in its context.
 */
final readonly class DisposableAgent implements Contracts\DisposableAgent
{
    /**
     * How many accounts it tries for one reply.
     */
    private const int ACCOUNTS_LIMIT = 2;

    /**
     * How long, in seconds, the driver may take.
     */
    private const int SECONDS_LIMIT = 30;

    /**
     * Runs the words after it with the file named first as their input.
     */
    private const string RUN_COMMAND = 'exec "$@" < "$0"';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private DriverImageResolver $images,
        private LoginFileWriter $logins,
        private DisposableAgentSettings $settings,
        private Filesystem $files,
        private LoggerInterface $log,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ask(string $prompt, string $reply): Option
    {
        foreach ($this->accounts() as $account) {
            foreach ($this->replyOn($account, $prompt, $reply) as $given) {
                return new Some($given);
            }
        }

        return None::create();
    }

    /**
     * The accounts with a login, the one of the setting first and the others newest first.
     *
     * @return Collection<int, Account>
     */
    private function accounts(): Collection
    {
        $preferredId = $this->settings->accountId();

        return Account::query()->held()->allowedForAllUsers()->newestFirst()->get()
            ->filter(fn (Account $account): bool => $this->logins->hasLogin($account->id, $account->provider))
            ->sortByDesc(static fn (Account $account): bool => $account->id === $preferredId)
            ->take(self::ACCOUNTS_LIMIT);
    }

    /**
     * The reply of the account's driver; none when it gave no valid one in time.
     *
     * @template TReply of Reply
     *
     * @param  Account  $account
     * @param  string  $prompt
     * @param  class-string<TReply>  $reply
     * @return Option<TReply>
     */
    private function replyOn(Account $account, string $prompt, string $reply): Option
    {
        $driver = $account->provider->disposableDriver();
        $name = 'journal-disposable-'.Str::lower((string) Str::ulid());
        $folder = "{$this->sharedRoot}/{$name}";

        try {
            $this->writePrompt($folder, $prompt, $reply::schema());

            $start = $this->startOf($account, $name, $folder, $driver, $reply::schema());
            $result = $this->containers->resultOfStart($start, self::SECONDS_LIMIT);
        } finally {
            $this->files->deleteDirectory($folder);
        }

        foreach ($driver->replyIn($result->output) as $values) {
            return $reply::ofValues($values);
        }

        $this->log->warning('A disposable agent gave no reply.', [
            'provider' => $account->provider->key(),
            'has_timed_out' => $result->exitCode->isEmpty(),
        ]);

        return None::create();
    }

    /**
     * Writes the prompt with the schema of its reply, the instruction, and the empty folder for the settings.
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

        $this->files->ensureDirectoryExists("{$folder}/settings");

        $this->files->put("{$folder}/prompt.json", $input);
        $this->files->put("{$folder}/schema.json", self::jsonOf($schema));
        $this->files->put("{$folder}/instruction.md", self::replyPrompt());
    }

    /**
     * The container of the driver: the prompt, the account's login and an empty settings folder, and nothing else.
     *
     * @param  Account  $account
     * @param  string  $name
     * @param  string  $folder
     * @param  DisposableDriver  $driver
     * @param  array<string, mixed>  $schema
     * @return ContainerStart
     */
    private function startOf(
        Account $account,
        string $name,
        string $folder,
        DisposableDriver $driver,
        array $schema,
    ): ContainerStart {
        $provider = $account->provider;
        $loginPath = $this->logins->loginPathOf($account->id, $provider);
        $promptPath = Mount::PROMPT_FOLDER.'/prompt.json';
        $settingsFolder = $driver->settingsFolder();
        $loginTarget = $provider->loginFilePathInContainer();
        $image = $this->images->providerImage($provider);
        $model = $this->settings->modelFor($provider);
        $effort = $this->settings->effortFor($provider);
        $command = $driver->command($model, $effort, self::replyPrompt(), self::jsonOf($schema));

        return new ContainerStart(
            image: $image->digest,
            name: $name,
            command: ['sh', '-c', self::RUN_COMMAND, $promptPath, ...$command],
            mounts: [
                Mount::readOnly($folder, Mount::PROMPT_FOLDER),
                Mount::readOnly("{$folder}/settings", $settingsFolder),
                Mount::readOnly($loginPath, $loginTarget),
            ],
            workingFolder: new Some('/tmp'),
        );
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
