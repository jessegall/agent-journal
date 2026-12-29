<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * The renames of one class move, looked up by name: each class's full name, written with one or two backslashes, and
 * each moved file's path. A text is read once, whatever the number of moves, so moving thousands of classes stays fast.
 */
final readonly class ClassRenamer
{
    /**
     * A run of characters a class name is made of: letters, digits, underscores and backslashes.
     */
    private const string NAME = '/[A-Za-z0-9_\\\\]+/';

    /**
     * A run of characters a file path is made of.
     */
    private const string PATH = '#[A-Za-z0-9_\\\\/.\-]+#';

    /**
     * @param  array<string, string>  $names  every old name, in both spellings, to its new name
     * @param  array<string, string>  $paths  old file path to new file path
     */
    private function __construct(private array $names, private array $paths) {}

    /**
     * @param  array<string, string>  $renames  old class to new class
     * @param  array<string, string>  $paths  old file path to new file path
     * @return self
     */
    public static function of(array $renames, array $paths): self
    {
        $names = [];

        foreach ($renames as $old => $new) {
            $names[$old] = $new;

            $escapedOld = str_replace('\\', '\\\\', $old);

            $names[$escapedOld] = str_replace('\\', '\\\\', $new);
        }

        return new self($names, $paths);
    }

    /**
     * The text with each moved class's whole name and each moved file's path replaced.
     */
    public function renamedText(string $text): string
    {
        $named = (string) preg_replace_callback(self::NAME, $this->renamedName(...), $text);

        if ($this->paths === []) {
            return $named;
        }

        return (string) preg_replace_callback(self::PATH, $this->renamedPath(...), $named);
    }

    /**
     * @param  array<int, string>  $match
     * @return string
     */
    private function renamedName(array $match): string
    {
        $name = ltrim($match[0], '\\');
        $leading = substr($match[0], 0, strlen($match[0]) - strlen($name));

        return $leading.($this->names[$name] ?? $name);
    }

    /**
     * The run with a moved path replaced, where the path starts the run or follows one of its slashes and ends where a
     * name ends.
     *
     * @param  array<int, string>  $match
     * @return string
     */
    private function renamedPath(array $match): string
    {
        $run = $match[0];

        foreach (self::startsOf($run) as $start) {
            foreach (self::endsOf($run, $start) as $end) {
                $candidate = substr($run, $start, $end - $start);

                if (isset($this->paths[$candidate])) {
                    return substr($run, 0, $start).$this->paths[$candidate].substr($run, $end);
                }
            }
        }

        return $run;
    }

    /**
     * Where a path may start in a run: its first character and each character after a slash.
     *
     * @param  string  $run
     * @return list<int>
     */
    private static function startsOf(string $run): array
    {
        $starts = [0];
        $slash = strpos($run, '/');

        while ($slash !== false) {
            $starts[] = $slash + 1;

            $slash = strpos($run, '/', $slash + 1);
        }

        return $starts;
    }

    /**
     * Where a path starting here may end: before each character that is not part of a name, and at the run's end.
     *
     * @param  string  $run
     * @param  int  $start
     * @return list<int>
     */
    private static function endsOf(string $run, int $start): array
    {
        $ends = [];
        $length = strlen($run);

        for ($at = $start + 1; $at < $length; $at++) {
            if (! ClassNameText::isNameSegment($run[$at])) {
                $ends[] = $at;
            }
        }

        $ends[] = $length;

        return $ends;
    }
}
