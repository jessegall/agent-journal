<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use App\Engine\Options\Option;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Keeps each request that waits for the password, encrypted and for some minutes, under an id nobody can guess.
 */
final readonly class KeptRequestCache
{
    /**
     * How long, in seconds, a request waits for the password.
     */
    public const int KEPT_SECONDS = 300;

    /**
     * The most bytes that are kept of one request.
     */
    private const int BYTES_LIMIT = 65_536;

    /**
     * How many characters the id has.
     */
    private const int ID_LENGTH = 40;

    public function __construct(private Repository $cache, private StringEncrypter $encrypter) {}

    /**
     * Keeps the request and gives its id; refused for one that is too large.
     */
    public function keep(KeptRequestData $kept): string
    {
        $written = $kept->toJson();

        if (strlen($written) > self::BYTES_LIMIT) {
            throw new HttpException(Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        $id = Str::random(self::ID_LENGTH);
        $content = $this->encrypter->encryptString($written);

        $this->cache->put(self::keyOf($id), $content, self::KEPT_SECONDS);

        return $id;
    }

    /**
     * Gives the request of the user and session once; none for an id that is unknown, too old, used or somebody else's.
     *
     * @param  string  $id
     * @param  User  $user
     * @param  Session  $session
     * @return Option<KeptRequestData>
     */
    public function take(string $id, User $user, Session $session): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($id)))
            ->map($this->encrypter->decryptString(...))
            ->map(KeptRequestData::from(...))
            ->filter(static fn (KeptRequestData $kept): bool => $kept->isOf($user, $session))
            ->filter(fn (): bool => $this->claims($id));
    }

    /**
     * Whether this is the first use of the id; of two at the same moment only one is.
     */
    private function claims(string $id): bool
    {
        $key = self::keyOf($id);
        $isFirst = $this->cache->add("{$key}.used", true, self::KEPT_SECONDS);

        $this->cache->forget($key);

        return $isFirst;
    }

    /**
     * The key of the request, from which its id cannot be read.
     */
    private static function keyOf(string $id): string
    {
        return 'kept-request.'.hash('sha256', $id);
    }
}
