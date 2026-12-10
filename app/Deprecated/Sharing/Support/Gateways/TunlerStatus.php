<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

use App\Deprecated\Sharing\Dtos\TunlerStatusOutput;
use App\Deprecated\Sharing\Exceptions\TunlerStatusUnreadable;
use JsonException;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * What `tunler status --json` reports: whether the journal is logged in with a working login, and to which host.
 *
 * @deprecated
 */
final readonly class TunlerStatus
{
    public function __construct(
        public bool $isLoggedIn,
        public string|null $host = null,
    ) {}

    /**
     * @throws TunlerStatusUnreadable
     */
    public static function fromOutput(string $output): self
    {
        try {
            $status = TunlerStatusOutput::from(json_decode($output, true, 4, JSON_THROW_ON_ERROR));
        } catch (JsonException|CannotCreateData|TypeError $failure) {
            throw TunlerStatusUnreadable::because($failure);
        }

        return new self($status->isLoggedIn && $status->isAuthenticated, $status->host);
    }
}
