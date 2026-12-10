<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Entries;

use App\Deprecated\Http\Middleware\Agents\AuthenticateAgent;

/**
 * Who a route answers, read from the middleware the router gathered for it, and the caller its refusal test sends in
 * its place.
 */
enum Caller: string
{
    case User = 'user';
    case Agent = 'agent';
    case Guest = 'guest';
    case Public = 'public';

    /**
     * The caller the gathered middleware lets in: an agent, a guest, a user,
     * and otherwise anyone.
     *
     * @param  list<string>  $middleware
     */
    public static function of(array $middleware): self
    {
        $named = fn (string $name) => in_array($name, $middleware, true);

        return match (true) {
            $named(AuthenticateAgent::class) => self::Agent,
            $named('guest') => self::Guest,
            $named('auth'), $named('journal.user') => self::User,
            default => self::Public,
        };
    }

    /**
     * Whether a test of a route this caller answers also shows the call of another caller refused.
     */
    public function isGuarded(): bool
    {
        return $this !== self::Public;
    }
}
