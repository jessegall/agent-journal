<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Writes the line with which an agent sends a file of its own to a chat, once.
 */
final readonly class UploadSendLink
{
    public const string ROUTE = 'uploads.send';

    /**
     * What the path of such an address begins with.
     */
    public const string PATH = '/uploads/send/';

    /**
     * How long the address can be used.
     */
    private const int MINUTES = 10;

    /**
     * The most files an agent sends in a day.
     */
    private const int DAILY_LIMIT = 100;

    private const int DAY_SECONDS = 86400;

    public function __construct(
        private UrlGenerator $urls,
        private Repository $cache,
        private RateLimiter $limiter,
    ) {}

    /**
     * Counts one more file of the actor; false when it sent all a day allows.
     */
    public function takeDailyShare(string $actorId): bool
    {
        $key = "uploads.sent.daily.{$actorId}";

        if ($this->limiter->tooManyAttempts($key, self::DAILY_LIMIT)) {
            return false;
        }

        $this->limiter->hit($key, self::DAY_SECONDS);

        return true;
    }

    /**
     * Takes the one use an address has; false when it was used before.
     */
    public function claim(string $once): bool
    {
        return $this->cache->add("uploads.sent.{$once}", true, self::MINUTES * 60);
    }

    /**
     * How the agent sends the file into the inbox as the actor.
     */
    public function textFor(string $inboxId, string $actorId): string
    {
        $end = CarbonImmutable::now()->addMinutes(self::MINUTES);

        $values = [
            'inbox' => $inboxId,
            'actor' => $actorId,
            'once' => (string) Str::ulid(),
        ];

        // Signed without the host, as a proxy may pass the journal another one than the agent uses.
        $address = $this->urls->to(
            $this->urls->temporarySignedRoute(self::ROUTE, $end, $values, absolute: false),
        );

        return __('inboxes.mcp.tools.create_upload.send', [
            'address' => $address,
            'minutes' => self::MINUTES,
        ]);
    }
}
