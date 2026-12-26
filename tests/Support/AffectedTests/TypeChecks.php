<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The type checks a change needs: PHPStan on the changed PHP files alone, and vue-tsc when a screen changed.
 */
final class TypeChecks
{
    private const string PHP = 'the types of the changed PHP files';

    private const string SCREENS = 'the types of the screens';

    /**
     * The command of each check by what it looks at. That of PHP gets the changed files behind it.
     */
    private const array COMMANDS = [
        self::PHP => ['php', 'vendor/bin/phpstan', 'analyse', '--memory-limit=2G'],
        self::SCREENS => [
            'node',
            '--max-old-space-size=4096',
            'node_modules/vue-tsc/bin/vue-tsc.js',
            '--noEmit',
            '--incremental',
            '--tsBuildInfoFile',
            'storage/framework/cache/screens.tsbuildinfo',
        ],
    ];

    /**
     * The PHP files whose types are checked, as phpstan.neon has them: the source of the app and of each domain.
     */
    private const string CHECKED_PHP = '~^(?:app|domain/(?:Core/)?[^/]+/src)/.+\.php$~';

    /**
     * The commands to run for the changed files that still exist, by what they look at.
     *
     * @param  list<string>  $files
     * @return array<string, list<string>>
     */
    public static function commandsFor(array $files): array
    {
        $commands = [];
        $phpFiles = array_values(preg_grep(self::CHECKED_PHP, $files) ?: []);

        if ($phpFiles !== []) {
            $commands[self::PHP] = [...self::COMMANDS[self::PHP], ...$phpFiles];
        }

        if (preg_grep('~\.(vue|ts)$~', $files) !== []) {
            $commands[self::SCREENS] = self::COMMANDS[self::SCREENS];
        }

        return $commands;
    }
}
