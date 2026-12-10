<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts;

use App\Deprecated\Accounts\Exceptions\SignInRefused;
use App\Deprecated\Drivers\Contracts\PastedSignIn;
use App\Deprecated\Shell\Attributes\DecodesAnyJson;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\FileUnreadable;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use App\Deprecated\Accounts\AgentUserService;

/**
 * An account's login on the accounts volume: one folder per account, holding the file its driver reads,
 * owned by the user agents run as and readable by it alone.
 *
 * @deprecated
 */
final readonly class AccountLoginService
{
    /**
     * The shortest string of a login file kept as a secret; shorter ones are names, flags and kinds.
     */
    private const int SECRET_BYTE_MINIMUM = 16;

    private const string GENERATIONS = 'credential-generations';

    public function __construct(
        private FileService $files,
        private AgentUserService $agentUser,
        private LoggerInterface $log,
    ) {}

    public static function generationFolder(string $attemptId): string
    {
        return self::GENERATIONS.'/'.$attemptId;
    }

    /**
     * Writes the files the pasted secret signs the account in with into its folder, owned by the agents' user and
     * readable by it alone.
     */
    public function write(string $accountId, PastedSignIn $signIn, #[SensitiveParameter] string $secret): void
    {
        $folder = FilePath::in(RootFolder::Accounts, $accountId);
        $this->writeFiles($folder, $signIn->loginFilesOf($secret));
    }

    /**
     * Every secret the account's files hold, as an agent's container sees them: each long string of a JSON file and
     * the whole of any other long file; none when a file cannot be read, as then the secrets are not known.
     *
     * @return Option<list<string>>
     */
    public function knownSecretsOf(string $accountId): Option
    {
        $folder = FilePath::in(RootFolder::Accounts, $accountId);

        try {
            $secrets = $this->secretsInFolder($folder);
        } catch (FileUnreadable $unreadable) {
            $context = [
                'account' => $accountId,
                'failure' => $unreadable->getMessage(),
            ];

            $this->log->warning('An account login could not be read, so its secrets are not known.', $context);

            return None::create();
        }

        return Some::create($secrets);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function writeFiles(FilePath $folder, #[SensitiveParameter] array $files): void
    {
        $owner = $this->agentUser->onVolume();
        $this->files->makeFolder($folder, Permission::OwnerOnly);
        $this->files->changeOwner($folder, $owner);

        foreach ($files as $name => $bytes) {
            $file = $folder->child($name);
            $this->files->write($file, $bytes, Permission::OwnerOnly);
            $this->files->changeOwner($file, $owner);
        }
    }

    /**
     * @param  array<string, string>  $files
     */
    public function stage(string $attemptId, #[SensitiveParameter] array $files): void
    {
        $root = FilePath::in(RootFolder::Accounts, self::GENERATIONS);
        $this->files->makeFolder($root, Permission::PassThrough);

        $lock = $root->child($attemptId.'.lock');

        $this->files->locked(
            $lock,
            fn () => $this->writeGeneration($root, $attemptId, $files),
        );
    }

    public function discardGeneration(string $attemptId): void
    {
        $root = FilePath::in(RootFolder::Accounts, self::GENERATIONS);
        $this->files->makeFolder($root, Permission::PassThrough);
        $lock = $root->child($attemptId.'.lock');
        $this->files->locked($lock, fn () => $this->deleteGeneration($root, $attemptId));
    }

    private function deleteGeneration(FilePath $root, string $attemptId): void
    {
        $depth = Depth::levels(Depth::LEVEL_LIMIT);
        $ready = $root->child($attemptId);
        $draft = $root->child($attemptId.'.writing');
        $this->files->deleteFolder($ready, $depth);
        $this->files->deleteFolder($draft, $depth);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function writeGeneration(
        FilePath $root,
        string $attemptId,
        #[SensitiveParameter]
        array $files,
    ): void {
        $ready = $root->child($attemptId);

        if ($this->files->isFolder($ready)) {
            $this->assertSameCredential($ready, $attemptId, $files);

            return;
        }

        $draft = $root->child($attemptId.'.writing');
        $this->files->deleteFolder($draft, Depth::levels(Depth::LEVEL_LIMIT));
        $this->writeFiles($draft, $files);
        $this->files->move($draft, $ready);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function assertSameCredential(
        FilePath $folder,
        string $attemptId,
        #[SensitiveParameter]
        array $files,
    ): void {
        foreach ($files as $name => $bytes) {
            $path = $folder->child($name);
            $staged = $this->files->readWhenPresent($path);

            if ($this->hasStagedCredentialsChanged($staged, $bytes)) {
                throw SignInRefused::changedReply($attemptId);
            }
        }
    }

    /**
     * Removes the account's folder and the login in it, with the driver's own folders a sign-in leaves inside it.
     */
    public function remove(string $accountId): void
    {
        $this->files->deleteFolder(FilePath::in(RootFolder::Accounts, $accountId), Depth::levels(Depth::LEVEL_LIMIT));
    }

    /** @param  \PhpOption\Option<*>  $staged */
    private function hasStagedCredentialsChanged(Option $staged, string $bytes): bool
    {
        return $staged->isEmpty() || ! hash_equals($staged->get(), $bytes);
    }

    /**
     * The secrets every file of the account's folder holds; none for an account with no folder.
     *
     * @return list<string>
     *
     * @throws FileUnreadable when a file cannot be read
     */
    private function secretsInFolder(FilePath $folder): array
    {
        $secrets = [];

        if (! $this->files->isFolder($folder)) {
            return $secrets;
        }

        foreach ($this->files->list($folder)->paths() as $file) {
            array_push($secrets, ...$this->secretsIn($this->files->read($file)));
        }

        return $secrets;
    }

    /**
     * The secrets one file holds, each of at least SECRET_BYTE_MINIMUM bytes: the strings of a JSON file, or else its
     * whole trimmed text.
     *
     * @return list<string>
     */
    #[DecodesAnyJson]
    private function secretsIn(#[SensitiveParameter] string $contents): array
    {
        $decoded = json_decode($contents, true);

        $strings = [trim($contents)];

        if (is_array($decoded)) {
            $strings = [];

            array_walk_recursive($decoded, function (mixed $value) use (&$strings): void {
                $strings[] = $value;
            });
        }

        return array_values(array_filter($strings, self::isSecret(...)));
    }

    private static function isSecret(mixed $value): bool
    {
        return is_string($value) && strlen($value) >= self::SECRET_BYTE_MINIMUM;
    }
}
