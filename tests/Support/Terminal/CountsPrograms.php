<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Stand-ins for the programs a script starts, each noting its start in a file before the real one runs.
 */
trait CountsPrograms
{
    /**
     * The programs that are counted.
     */
    private const array COUNTED = [
        'cat',
        'cut',
        'date',
        'getconf',
        'grep',
        'head',
        'id',
        'jq',
        'mkdir',
        'mv',
        'paste',
        'ps',
        'rm',
        'sed',
        'sleep',
        'sort',
        'stat',
        'tail',
        'tr',
        'wc',
    ];

    /**
     * Puts the stand-ins in the folder and gives the path they are found on first. A sleep of whole seconds moves the
     * clock in the folder that far and takes a short while; at a moment of that clock a file of that name appears.
     *
     * @param  string  $folder
     * @param  array<string, int>  $moments  the file made in the folder, and the second of the clock it is made at
     * @return string
     */
    private function countingPathIn(string $folder, array $moments = []): string
    {
        $finder = new ExecutableFinder();

        $appear = collect($moments)
            ->map(static fn (int $second, string $file): string => sprintf(
                '[ "$now" -lt %d ] || : > \'%s/%s\'',
                $second,
                $folder,
                $file,
            ))
            ->implode("\n");

        File::ensureDirectoryExists("{$folder}/counting");

        File::put("{$folder}/clock", "0\n");
        File::put("{$folder}/started", '');

        foreach (self::COUNTED as $name) {
            $real = $finder->find($name);

            if ($real === null) {
                continue;
            }

            $wait = $name !== 'sleep' ? "exec {$real} \"\$@\"" : <<<SH
                case \$1 in
                    *.*) exec {$real} "\$1" ;;
                esac
                now=\$((now + \$1))
                echo "\$now" > '{$folder}/clock'
                {$appear}
                exec {$real} 0.05
                SH;

            $note = "read -r now < '{$folder}/clock'\necho \"{$name} \$now \${1:-}\" >> '{$folder}/started'";

            File::put("{$folder}/counting/{$name}", "#!/bin/sh\n{$note}\n{$wait}\n");

            File::chmod("{$folder}/counting/{$name}", 0755);
        }

        return "{$folder}/counting:".getenv('PATH');
    }

    /**
     * Every program started, with the second of the clock and its first word.
     *
     * @param  string  $folder
     * @return Collection<int, array{name: string, second: int, word: string}>
     */
    private function startedIn(string $folder): Collection
    {
        return collect(File::lines("{$folder}/started")->all())
            ->filter()
            ->map(static function (string $line): array {
                [$name, $second, $word] = explode(' ', $line, 3) + ['', '0', ''];

                return [
                    'name' => $name,
                    'second' => (int) $second,
                    'word' => $word,
                ];
            })
            ->values();
    }
}
