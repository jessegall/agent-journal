<?php

declare(strict_types=1);

namespace App\Deprecated\Installation;

use App\Deprecated\Installation\Data\FactoryResetAccount;
use App\Deprecated\Installation\Dtos\ResetUser;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\Permission;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Session\Session;
use LogicException;
use PhpOption\Option;
use App\Deprecated\Installation\FactoryResetStorage;

/** Seals just the signed-in account and the browser's login before the updater wipes the volumes. 
 * @deprecated
 */
final readonly class FactoryResetAccountFile
{
    public function __construct(
        private FileService $files,
        private Encrypter $encryption,
        private Guard $auth,
        private FactoryResetStorage $paths,
    ) {}

    public function request(ResetUser $user, Session $session): void
    {
        $guard = $this->auth;

        if (! $this->isSessionGuard($guard)) {
            throw new LogicException('A factory reset requires a browser session guard.');
        }

        $account = FactoryResetAccount::from([
            'userId' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'passwordHash' => $user->passwordHash,
            'verifiedAt' => $user->verifiedAt,
            'sessionId' => $session->getId(),
            'sessionKey' => $guard->getName(),
            'csrfToken' => $session->token(),
        ]);

        $path = $this->paths->request;
        $sealed = $this->encryption->encrypt($account->toArray());
        $this->files->write($path, $sealed, Permission::OwnerOnly);
    }

    /** @return Option<FactoryResetAccount> */
    public function awaitingRestoration(): Option
    {
        return $this->files->readWhenPresent($this->paths->restoration)
            ->map(fn (string $sealed) => FactoryResetAccount::from($this->encryption->decrypt($sealed)));
    }

    public function finishRestoration(): void
    {
        $this->files->delete($this->paths->restoration);
    }

    /** @phpstan-assert-if-true SessionGuard $guard */
    private function isSessionGuard(mixed $guard): bool
    {
        return $guard instanceof SessionGuard;
    }
}
