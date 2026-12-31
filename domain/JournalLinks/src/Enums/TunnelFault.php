<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a tunnel is not open.
 */
enum TunnelFault: string
{
    use ComparesSelf;

    /**
     * The service does not answer; the program goes on trying.
     */
    case NotReached = 'not-reached';

    /**
     * The address is open somewhere else.
     */
    case InUse = 'in-use';

    /**
     * The name belongs to another account of the service.
     */
    case NameTaken = 'name-taken';

    /**
     * The account has as many tunnels open as it may have.
     */
    case TooMany = 'too-many';

    /**
     * The service no longer takes the version of the program.
     */
    case TooOld = 'too-old';

    /**
     * The program ended without saying why.
     */
    case DidNotStart = 'did-not-start';

    /**
     * The key cannot be opened any more, such as after the journal moved.
     */
    case KeyLost = 'key-lost';

    /**
     * The place that keeps the key did not answer.
     */
    case KeyUnavailable = 'key-unavailable';

    /**
     * The program closed an open tunnel without saying why.
     */
    case Ended = 'ended';

    /**
     * Whether another try by itself can get past it.
     */
    public function isPassing(): bool
    {
        return $this->isOneOf(
            self::NotReached,
            self::InUse,
            self::TooMany,
            self::DidNotStart,
            self::KeyUnavailable,
            self::Ended,
        );
    }

    /**
     * What the user reads, with the name of the service.
     */
    public function label(string $service): string
    {
        return __("journal-links.tunnels.faults.{$this->value}", ['service' => $service]);
    }
}
