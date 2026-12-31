<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Fit;

use App\Engine\Extensions\Fit\Dto\TriedPackage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Process\Factory;
use Illuminate\Support\Str;
use Symfony\Component\Process\PhpExecutableFinder;

/**
 * Loads every class of an extension in a program of its own, so one that cannot load takes only that program along.
 */
final readonly class FitTrial
{
    private const string PROGRAM = 'app/Engine/Extensions/Fit/Trial/try.php';

    private const string FAULT_MARK = 'FAULT ';

    private const int SECONDS = 60;

    /**
     * How PHP names the methods a class leaves out, and a signature that no longer matches.
     */
    private const array FATALS = [
        '~contains \d+ abstract methods? .*?remaining methods? \((.+?)\) in ~s',
        '~Declaration of (.+?) must be compatible with ~s',
        '~Fatal error:\s+(.+?) in /~s',
    ];

    public function __construct(private Factory $processes) {}

    /**
     * What the package misses, the first one first; none when it fits.
     *
     * @param  TriedPackage  $tried
     * @param  array<string, string>  $others  the folders of every other extension, by namespace
     * @return Option<string>
     */
    public function faultOf(TriedPackage $tried, array $others): Option
    {
        $php = new PhpExecutableFinder()->find();

        // Without a PHP to start, nothing is known against the extension.
        if ($php === false) {
            return new None();
        }

        $input = json_encode([
            'base' => base_path(),
            'folders' => $tried->folders,
            'others' => $others,
        ], JSON_THROW_ON_ERROR);

        $result = $this->processes->newPendingProcess()->timeout(self::SECONDS)
            ->input($input)
            ->run([$php, '-d', 'display_errors=stderr', '-d', 'log_errors=0', base_path(self::PROGRAM)]);

        $found = Str::of($result->output())->explode("\n")
            ->filter(static fn (string $line): bool => str_starts_with($line, self::FAULT_MARK))
            ->map(static fn (string $line): string => Str::after($line, self::FAULT_MARK))
            ->unique()
            ->take(3)
            ->implode(', ');

        if ($result->successful()) {
            return Option::fromValue($found)->filter(filled(...));
        }

        return Option::fromValue(self::fatalOf($result->errorOutput().$result->output()))->filter(filled(...));
    }

    /**
     * The part of the fatal error that says what is wrong.
     */
    private static function fatalOf(string $output): string
    {
        foreach (self::FATALS as $pattern) {
            if (preg_match($pattern, $output, $found) === 1) {
                return Str::squish($found[1]);
            }
        }

        return Str::limit(Str::squish($output), 200);
    }
}
