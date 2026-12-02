<?php

declare(strict_types=1);

namespace App\Support\Run;

use App\Support\CallKey;

/**
 * The admitted run to fetch and start, the request key that takes it, and the environment its child inherits; an
 * empty id names no run.
 */
final readonly class PendingAdmission
{
    /**
     * The variables a command's own process is given from the caller's environment; everything else, the service's
     * credentials among it, stays with the caller.
     */
    private const array PERMITTED_VARIABLES = [
        'PATH',
        'HOME',
        'USER',
        'LOGNAME',
        'SHELL',
        'PWD',
        'TMPDIR',
        'TZ',
        'TERM',
        'COLORTERM',
        'NO_COLOR',
        'LANG',
        'LANGUAGE',
    ];

    /**
     * The locale variables, LC_ALL, LC_CTYPE and the rest, which a command reads under their shared prefix.
     */
    private const string LOCALE_PREFIX = 'LC_';

    /**
     * @param  array<string, string>  $environment
     */
    public function __construct(
        public string $admissionId,
        public CallKey $requestKey,
        public array $environment,
    ) {}

    /**
     * The environment snapshot a command runs with, taken at submission from an allowlist, so a variable only the
     * worker holds never reaches the command.
     *
     * @return array<string, string>
     */
    public static function childEnvironment(): array
    {
        return array_filter(
            getenv(),
            fn (string $name) => in_array($name, self::PERMITTED_VARIABLES, true)
                || str_starts_with($name, self::LOCALE_PREFIX),
            ARRAY_FILTER_USE_KEY,
        );
    }

    public function isNamed(): bool
    {
        return $this->admissionId !== '';
    }
}
