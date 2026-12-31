<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * A request that waits for the password: what was sent and where to, and the user and session it belongs to.
 */
final class KeptRequestData extends JournalData
{
    /**
     * @param  string  $method
     * @param  string  $address
     * @param  array<array-key, mixed>  $input
     * @param  string  $userId
     * @param  string  $sessionDigest
     * @param  string  $passwordDigest
     */
    public function __construct(
        public readonly string $method,
        public readonly string $address,
        #[RawData('what the browser sent, for the action to read')]
        public readonly array $input,
        public readonly string $userId,
        public readonly string $sessionDigest,
        public readonly string $passwordDigest,
    ) {}

    /**
     * What is kept of the request the user made in the session.
     */
    public static function of(Request $request, User $user): self
    {
        $input = $request->isJson() ? $request->json()->all() : $request->request->all();

        return self::from([
            'method' => $request->method(),
            'address' => $request->getRequestUri(),
            'input' => self::withoutPasswords($input),
            'userId' => $user->actorId(),
            'sessionDigest' => self::digestOf($request->session()->getId()),
            'passwordDigest' => self::digestOf($user->getAuthPassword()),
        ]);
    }

    /**
     * Whether the request is of this user in this session, with the password they had then.
     */
    public function isOf(User $user, Session $session): bool
    {
        return $this->userId === $user->actorId()
            && hash_equals($this->sessionDigest, self::digestOf($session->getId()))
            && hash_equals($this->passwordDigest, self::digestOf($user->getAuthPassword()));
    }

    /**
     * The request as the browser would send it now, with the headers and cookies of the one that brought the password.
     */
    public function requestLike(Request $confirming): Request
    {
        $server = [
            ...$confirming->server->all(),
            'CONTENT_TYPE' => 'application/json',
        ];

        unset($server['HTTP_CONTENT_TYPE'], $server['CONTENT_LENGTH'], $server['HTTP_CONTENT_LENGTH']);

        return Request::create(
            $this->address,
            $this->method,
            cookies: $confirming->cookies->all(),
            server: $server,
            content: json_encode($this->input, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * What was sent without each field named as a password, also in a group: an action that asks for one needs none.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    private static function withoutPasswords(array $input): array
    {
        $passwords = array_filter($input, self::isPasswordName(...), ARRAY_FILTER_USE_KEY);
        $kept = array_diff_key($input, $passwords);

        return array_map(
            static fn (mixed $value): mixed => is_array($value) ? self::withoutPasswords($value) : $value,
            $kept,
        );
    }

    /**
     * Whether a field of this name holds a password.
     */
    private static function isPasswordName(int|string $name): bool
    {
        return Str::contains((string) $name, 'password', ignoreCase: true);
    }

    /**
     * A digest that stands for the value, which itself is not kept.
     */
    private static function digestOf(string $value): string
    {
        return hash('sha256', $value);
    }
}
