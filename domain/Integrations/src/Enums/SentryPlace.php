<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Where a Sentry runs.
 */
enum SentryPlace: string
{
    case Cloud = 'cloud';
    case Server = 'server';

    /**
     * The MCP address of the Sentry of sentry.io.
     */
    private const string CLOUD_ADDRESS = 'https://mcp.sentry.dev/mcp';

    /**
     * The address that is filled in; none for a server, whose address only its owner knows.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        return match ($this) {
            self::Cloud => new Some(self::CLOUD_ADDRESS),
            self::Server => new None(),
        };
    }

    /**
     * Its name on its card and above its form.
     */
    public function label(): string
    {
        return __("integrations.sentry.{$this->value}.title");
    }

    /**
     * What stands under the name on its card.
     */
    public function line(): string
    {
        return __("integrations.sentry.{$this->value}.card");
    }
}
