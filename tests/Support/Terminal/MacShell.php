<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

use Closure;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use ReflectionClass;
use Tests\Support\Attributes\TestSubject;

/**
 * The sh of a Mac, which is bash 3.2 and reads some lines otherwise than the sh of the test image.
 */
final readonly class MacShell
{
    /**
     * Where the test image holds that shell, under the name sh.
     */
    private const string FOLDER = '/opt/bash-3.2';

    /**
     * The list of the scripts a client brings to the machine of a user, each behind its name there.
     */
    private const string CLIENT_FILES = 'installer/client-files.txt';

    /**
     * The folder of a domain whose scripts run on such a machine too.
     */
    private const string MACHINE_SCRIPTS = '/resources/terminal/';

    /**
     * Whether the class tests a script that runs on the machine of a user, so on a Mac too.
     *
     * @param  class-string  $test
     * @return bool
     */
    public static function runs(string $test): bool
    {
        foreach (new ReflectionClass($test)->getAttributes(TestSubject::class) as $attribute) {
            $script = $attribute->newInstance()->subject;

            return Str::endsWith($script, '.sh')
                && (Str::contains($script, self::MACHINE_SCRIPTS) || in_array($script, self::clientScripts(), true));
        }

        return false;
    }

    /**
     * Runs the work with that shell in the place of sh, for every program that is found by its name.
     */
    public static function during(Closure $work): mixed
    {
        Assert::assertFileExists(self::FOLDER.'/sh', 'This image has no sh of a Mac: build the image anew.');

        $path = (string) getenv('PATH');
        $kept = [$_ENV['PATH'] ?? null, $_SERVER['PATH'] ?? null];

        self::usePath(self::FOLDER.":{$path}");

        try {
            return $work();
        } finally {
            putenv("PATH={$path}");

            [$_ENV['PATH'], $_SERVER['PATH']] = $kept;

            $_ENV = array_filter($_ENV, is_string(...));
            $_SERVER = array_filter($_SERVER, static fn (mixed $value): bool => $value !== null);
        }
    }

    private static function usePath(string $path): void
    {
        putenv("PATH={$path}");

        $_ENV['PATH'] = $path;
        $_SERVER['PATH'] = $path;
    }

    /**
     * @return list<string>
     */
    private static function clientScripts(): array
    {
        static $scripts = null;

        return $scripts ??= array_map(
            static fn (string $line): string => Str::after($line, "\t"),
            file(base_path(self::CLIENT_FILES), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
        );
    }
}
