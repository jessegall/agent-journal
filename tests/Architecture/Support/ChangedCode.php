<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The lines a change touched, so a run that judges a change names what the change breaks and no older fault in the same
 * files.
 */
final readonly class ChangedCode
{
    /**
     * The environment variable naming the file with the changed lines of each file as JSON.
     */
    public const string LINES = 'ARCHITECTURE_CHANGED_LINES';

    /**
     * A file of the project in a finding, with its line when the finding names one.
     */
    private const string PLACE = '~(?:/app/)?\b((?:app|bootstrap|config|database|domain|installer|lang|resources|routes|scripts|tests|tools)/[\w./-]+\.\w+)(?::(\d+))?~';

    /**
     * @param  list<string>  $files
     * @param  array<string, list<array{int, int}>>  $ranges  the first and last line of each changed part, by file
     */
    public function __construct(private array $files, private array $ranges = []) {}

    /**
     * The changed files with the lines the run was told of; every line of a file it was told nothing of.
     *
     * @param  list<string>  $files
     * @return self
     */
    public static function ofRun(array $files): self
    {
        $path = (string) getenv(self::LINES);
        $json = $path === '' ? '' : (string) file_get_contents($path);

        return new self($files, (array) json_decode($json, true));
    }

    /**
     * What of a finding is about the change: its lines that name a changed place, or all of one that names no place at
     * all; none when it is only about other code.
     */
    public function findingIn(string $finding): string|null
    {
        if (preg_match(self::PLACE, $finding) !== 1) {
            return $finding;
        }

        $named = array_filter(explode("\n", $finding), $this->isNamedIn(...));

        return $named === [] ? null : implode("\n", $named);
    }

    /**
     * Whether the text names a changed file, on a changed line when it names one.
     */
    private function isNamedIn(string $text): bool
    {
        preg_match_all(self::PLACE, $text, $places, PREG_SET_ORDER);

        return array_any(
            $places,
            fn (array $place): bool => in_array($place[1], $this->files, true)
                && $this->isChanged($place[1], (int) ($place[2] ?? 0)),
        );
    }

    /**
     * Whether the line of the file was changed; so is any line when none is named or nothing is known of the file.
     */
    private function isChanged(string $file, int $line): bool
    {
        if ($line === 0 || ! array_key_exists($file, $this->ranges)) {
            return true;
        }

        return array_any($this->ranges[$file], static fn (array $range): bool => $line >= $range[0] && $line <= $range[1]);
    }
}
