<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * The environment the journal runs in, as its settings name it.
 */
#[Scoped]
final readonly class AppEnvironment
{
    /**
     * The environment the journal runs in while it is developed.
     */
    private const string DEVELOPMENT = 'local';

    /**
     * The environment its tests run in.
     */
    private const string TESTS = 'testing';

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

    /**
     * Whether a mistake in the code is refused rather than only noted: while it is developed, and in its tests.
     */
    public function refusesMistakes(): bool
    {
        return $this->isDevelopment() || $this->environment === self::TESTS;
    }
}
