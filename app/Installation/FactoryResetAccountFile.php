<?php

declare(strict_types=1);

namespace App\Installation;

use App\Access\Models\User;
use App\Installation\Data\FactoryResetAccount;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Auth\SessionGuard;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Session\Session;
use LogicException;
use PhpOption\Option;

/** Seals just the signed-in account and the browser's login before the updater wipes the volumes. */
final readonly class FactoryResetAccountFile
{
    public function __construct(
        private FileService $files,
        private Encrypter $encryption,
        private Guard $auth,
        #[Config('journal.installation.factory_reset')]
        private string $request,
        #[Config('journal.installation.factory_reset_account')]
        private string $restoration,
    ) {}

    public function request(User $user, Session $session): void
    {
        $guard = $this->auth;

        if (! $guard instanceof SessionGuard) {
            throw new LogicException('A factory reset requires a browser session guard.');
        }

        $account = FactoryResetAccount::from([
            'userId' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'passwordHash' => $user->getAuthPassword(),
            'verifiedAt' => $user->email_verified_at,
            'sessionId' => $session->getId(),
            'sessionKey' => $guard->getName(),
            'csrfToken' => $session->token(),
        ]);
        $path = FilePath::in(RootFolder::Project, $this->request);
        $sealed = $this->encryption->encrypt($account->toArray());
        $this->files->write($path, $sealed, Permission::OwnerOnly);
    }

    public function isPending(): bool
    {
        return $this->files->exists(FilePath::in(RootFolder::Project, $this->request))
            || $this->files->exists(FilePath::in(RootFolder::Project, $this->restoration));
    }

    /** @return Option<FactoryResetAccount> */
    public function awaitingRestoration(): Option
    {
        return $this->files->readWhenPresent(FilePath::in(RootFolder::Project, $this->restoration))
            ->map(fn (string $sealed) => FactoryResetAccount::from($this->encryption->decrypt($sealed)));
    }

    public function finishRestoration(): void
    {
        $this->files->delete(FilePath::in(RootFolder::Project, $this->restoration));
    }
}
