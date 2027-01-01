<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Session\EncryptedStore;
use Illuminate\Session\SessionManager;
use Illuminate\Session\Store;
use SensitiveParameter;

/**
 * Reads whether a session is still signed in as an account, without ever writing, renewing or touching it.
 */
final readonly class DemoSessionReader
{
    public function __construct(
        private SessionManager $sessions,
        private Factory $auth,
        private Encrypter $encrypter,
        private Repository $config,
    ) {}

    /**
     * Whether the stored session still exists and is that of the account.
     */
    public function isSignedInAs(#[SensitiveParameter] string $sessionId, string $actorId): bool
    {
        $handler = $this->sessions->driver()->getHandler();
        $name = (string) $this->config->get('session.cookie');
        $serialization = (string) $this->config->get('session.serialization', 'php');

        $store = $this->config->get('session.encrypt')
            ? new EncryptedStore($name, $handler, $this->encrypter, $sessionId, $serialization)
            : new Store($name, $handler, $sessionId, $serialization);

        $store->start();

        $guard = $this->auth->guard('web');

        return (string) $store->get($guard->getName()) === $actorId;
    }
}
