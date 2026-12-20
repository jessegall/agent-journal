<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use Illuminate\Container\Attributes\Config;

/**
 * The environment the journal runs in, as its settings name it.
 */
final readonly class AppEnvironment
{
    /**
     * The environment the journal runs in while it is developed.
     */
    private const string DEVELOPMENT = 'local';

    public function __construct(
        #[Config('app.env')]
        private string $environment,
    ) {}

    /**
     * Whether the journal runs from a checkout of its code while it is developed.
     */
    public function isDevelopment(): bool
    {
        return $this->environment === self::DEVELOPMENT;
    }
}
