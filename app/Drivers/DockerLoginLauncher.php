<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\ProviderSignIn;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\Option;
use App\Engine\Sessions\DriverImageResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Runs a provider's own login in its agent image: the login writes its file into a folder of its own under the
 * accounts folder, and reads a pasted code from a reply folder beside it.
 */
final readonly class DockerLoginLauncher implements LoginLauncher
{
    public const string CONTAINER_PREFIX = 'journal-login-';

    /**
     * The folder under the accounts folder each login keeps its own folders in.
     */
    private const string LOGINS_FOLDER = 'logins';

    private const string REPLY_NAME = 'code';

    /**
     * The login runs as the agent image's own user, which must write its login file and read the reply.
     */
    private const int SHARED_FOLDER_MODE = 0777;

    private const string LABEL = 'journal.account-login';

    public function __construct(
        private DockerService $docker,
        private DriverImageResolver $images,
        private Filesystem $files,
        private LoginFileWriter $logins,
        #[Config('journal.accounts.root')]
        private string $root,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(string $loginId, AccountProvider $provider): string
    {
        $image = $this->preparedImage($provider)->getOrThrow(DriverImagePreparing::refusal());

        $start = $this->containerStartOf($loginId, $provider, $image->imageDigest);

        return $this->docker->startContainer($start)->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isPrepared(AccountProvider $provider): bool
    {
        return $this->preparedImage($provider)->isDefined();
    }

    /**
     * The prepared image for this sign-in attempt, or none while it is being built.
     *
     * @return Option<DriverImageData>
     */
    private function preparedImage(AccountProvider $provider): Option
    {
        return once(fn (): Option => $this->images->preparedProviderReceipt($provider));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $containerId): string
    {
        return $this->docker->outputOf($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunning(string $containerId): bool
    {
        return $this->docker->isRunning($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function submitCode(string $loginId, #[\SensitiveParameter] string $code): void
    {
        $folder = $this->makeSharedFolder($this->replyFolderOf($loginId));
        $path = $folder.'/'.self::REPLY_NAME;

        $this->files->put($path, trim($code));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountNameSourceOf(string $loginId, AccountProvider $provider): Option
    {
        $path = $this->configFolderOf($loginId).'/'.$provider->signIn()->accountNameFile();

        return Option::fromValue($path)->filter($this->files->exists(...))->map($this->files->get(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function finish(string $loginId, AccountProvider $provider, string $containerId, string $output): Option
    {
        $loginPath = $this->configFolderOf($loginId).'/'.$provider->signIn()->loginFile();
        $writtenLogin = Option::fromValue($loginPath)->filter($this->files->exists(...))->map($this->files->get(...));
        $login = $provider->signIn()->loginOf($output, $writtenLogin);

        foreach ($login as $written) {
            $this->logins->write($loginId, $provider, $written);
        }

        $this->docker->removeContainer($containerId);

        $this->files->deleteDirectory($this->folderOf($loginId));

        return $login;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function discard(string $loginId, string $containerId): void
    {
        $this->docker->removeContainer($containerId);

        $this->files->deleteDirectory($this->folderOf($loginId));
    }

    /**
     * The login's container: the provider's login command in its image, with its own config and reply folders.
     */
    private function containerStartOf(string $loginId, AccountProvider $provider, string $image): ContainerStart
    {
        $configSource = $this->makeSharedFolder($this->configFolderOf($loginId));
        $replySource = $this->makeSharedFolder($this->replyFolderOf($loginId));
        $target = dirname(ProviderSignIn::LOGIN_CODE_FILE);
        $name = self::CONTAINER_PREFIX.strtolower($loginId);
        $command = $provider->signIn()->loginCommand();

        $configMount = Mount::from([
            'source' => $configSource,
            'target' => $provider->signIn()->loginFolder(),
            'isReadOnly' => false,
        ]);

        $start = new ContainerStart(
            image: $image,
            name: $name,
            command: $command,
            mounts: [$configMount, Mount::readOnly($replySource, $target)],
            labels: [self::LABEL => $loginId],
        );

        return $start->withPurpose(ContainerPurpose::SignIn)->asTemporary();
    }

    /**
     * Makes the folder, open to the image's own user, and gives its path.
     */
    private function makeSharedFolder(string $folder): string
    {
        $this->files->ensureDirectoryExists($folder);

        $this->files->chmod($folder, self::SHARED_FOLDER_MODE);

        return $folder;
    }

    /**
     * The login's own folder under the accounts folder.
     */
    private function folderOf(string $loginId): string
    {
        return "{$this->root}/".self::LOGINS_FOLDER."/{$loginId}";
    }

    /**
     * Where the login's driver writes its login file.
     */
    private function configFolderOf(string $loginId): string
    {
        return $this->folderOf($loginId).'/config';
    }

    /**
     * Where the pasted code waits for the login's driver.
     */
    private function replyFolderOf(string $loginId): string
    {
        return $this->folderOf($loginId).'/reply';
    }
}
