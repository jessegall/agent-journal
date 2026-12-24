<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A service that gives this journal an address on the internet.
 */
enum TunnelProvider: string
{
    use ComparesSelf;

    /**
     * Runs on a server of the user's own, and gives the same address each time.
     */
    case Tunler = 'tunler';

    /**
     * Gives an address of its own, a new one at each start unless the account has a fixed one.
     */
    case Ngrok = 'ngrok';

    /**
     * The name of the service.
     */
    public function label(): string
    {
        return match ($this) {
            self::Tunler => __('journal-links.tunnel.providers.tunler'),
            self::Ngrok => __('journal-links.tunnel.providers.ngrok'),
        };
    }

    /**
     * What the key is, in the words of the service.
     */
    public function keyHint(): string
    {
        return match ($this) {
            self::Tunler => __('journal-links.tunnel.key_hints.tunler'),
            self::Ngrok => __('journal-links.tunnel.key_hints.ngrok'),
        };
    }

    /**
     * Whether the user names the server the service runs on.
     */
    public function needsServer(): bool
    {
        return $this->is(self::Tunler);
    }
}
