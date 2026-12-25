<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The type checks a change needs: that of PHP when PHP changed, and that of the screens when a screen changed.
 */
final class TypeChecks
{
    /**
     * The command of each check by what it looks at. Both remember what they found, so they only look at what changed and
     * at what uses that; a new worktree gets PHPStan's memory from tools/types-memory.sh.
     */
    private const array COMMANDS = [
        'the types of PHP' => ['php', 'vendor/bin/phpstan', 'analyse', '--memory-limit=2G'],
        'the types of the screens' => [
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
     * The files each check is for.
     */
    private const array FILES = [
        'the types of PHP' => '~\.php$~',
        'the types of the screens' => '~\.(vue|ts)$~',
    ];

    /**
     * The commands to run for the changed files, by what they look at.
     *
     * @param  list<string>  $files
     * @return array<string, list<string>>
     */
    public static function commandsFor(array $files): array
    {
        return array_filter(
            self::COMMANDS,
            static fn (string $subject): bool => preg_grep(self::FILES[$subject], $files) !== [],
            ARRAY_FILTER_USE_KEY,
        );
    }
}
