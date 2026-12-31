<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Enums\SnapshotResult;
use Illuminate\Support\Str;

/**
 * The exact copy of a checkout a check reads: its head, each changed path and its changed lines, each file copied with
 * its sha256, each file left out and why, and how the copy ended; its digest pins the whole copy.
 */
final readonly class CheckoutSnapshot
{
    /**
     * @param  string  $folder
     * @param  SnapshotResult  $result
     * @param  string  $head
     * @param  list<string>  $changes  each changed path after its Git status, such as "M  edited.php"
     * @param  array<string, list<array{int, int}>>  $lines  the first and last line of each changed part, by path
     * @param  array<string, string>  $files  the sha256 of each file copied, by its path
     * @param  array<string, string>  $denied  the reason each file was left out, by its path
     * @param  Option<string>  $config  the project's own settings for the checker, as they stand in its file
     * @param  RunReach  $reach  whether the check reads only the changes or every file
     * @param  list<string>  $dirty  each path the checkout had not committed when the whole project was copied
     */
    private function __construct(
        public string $folder,
        public SnapshotResult $result,
        public string $head,
        public array $changes,
        public array $lines,
        public array $files,
        public array $denied,
        public Option $config = new None(),
        public RunReach $reach = RunReach::Project,
        public array $dirty = [],
    ) {}

    /**
     * The snapshot in the folder as the snapshot script printed it; unavailable when it printed no result.
     */
    public static function fromPrinted(string $folder, string $printed): self
    {
        $result = SnapshotResult::Unavailable;
        $head = 'none';
        $dirty = [];
        $changes = [];
        $lines = [];
        $files = [];
        $denied = [];
        $config = new None();
        $reach = RunReach::Project;

        foreach (explode("\n", $printed) as $line) {
            $fields = explode("\t", $line);

            match ($fields[0]) {
                'head' => $head = $fields[1] ?? 'none',
                'reach' => $reach = RunReach::from($fields[1] ?? RunReach::Project->value),
                'change' => $changes[] = implode(' ', array_slice($fields, 1, 2)),
                'lines' => isset($fields[3]) ? $lines[$fields[3]][] = [(int) $fields[1], (int) $fields[2]] : null,
                'file' => isset($fields[3]) ? $files[$fields[3]] = $fields[1] : null,
                'denied' => isset($fields[2]) ? $denied[$fields[2]] = $fields[1] : null,
                'dirty' => isset($fields[1]) ? $dirty[] = $fields[1] : null,
                'config' => isset($fields[1]) ? $config = new Some((string) base64_decode($fields[1])) : null,
                'result' => $result = self::resultIn($fields),
                default => null,
            };
        }

        $copied = $result === SnapshotResult::Captured ? $files : [];

        return new self(
            $folder,
            $result,
            $head,
            $changes,
            $lines,
            $copied,
            $denied,
            $config,
            $reach,
            $dirty,
        );
    }

    /**
     * The same snapshot, with the text as the project's settings for the checker.
     */
    public function withConfig(string $config): self
    {
        return new self(
            $this->folder,
            $this->result,
            $this->head,
            $this->changes,
            $this->lines,
            $this->files,
            $this->denied,
            new Some($config),
            $this->reach,
            $this->dirty,
        );
    }

    /**
     * The snapshot of a checkout that could not be taken at all.
     */
    public static function unavailable(string $folder): self
    {
        return new self(
            $folder,
            SnapshotResult::Unavailable,
            'none',
            [],
            [],
            [],
            [],
        );
    }

    /**
     * One digest over the head and every file copied, so another copy has another digest.
     */
    public function digest(): string
    {
        $files = $this->files;

        ksort($files);

        return 'sha256:'.hash('sha256', (string) json_encode([$this->head, $files]));
    }

    /**
     * Those of the files a check reads that are in the copy: each changed one with its changed lines, or every one for the
     * whole project. A changed file that was not copied is named too, so the check says it could not look at it.
     *
     * @param  FilesToCheck  $wanted
     * @return list<array{path: string, lines?: list<array{int, int}>}>
     */
    public function filesToCheck(FilesToCheck $wanted): array
    {
        if (! $this->reach->is(RunReach::Changes)) {
            $paths = array_keys($this->files);
        } else {
            $paths = $this->presentChanges();
        }

        $files = [];

        foreach ($paths as $path) {
            if ($wanted->holds((string) $path)) {
                $files[] = [
                    'path' => (string) $path,
                    ...$this->linesOf((string) $path),
                ];
            }
        }

        return $files;
    }

    /**
     * Whether the copy is whole and a check may read it.
     */
    public function isCaptured(): bool
    {
        return $this->result === SnapshotResult::Captured;
    }

    /**
     * Each changed path that is still there, a renamed one under its new name.
     *
     * @return list<string>
     */
    private function presentChanges(): array
    {
        $paths = [];

        foreach ($this->changes as $change) {
            $path = trim(Str::afterLast(substr($change, 3), ' -> '), '"');
            $isDeleted = str_contains(substr($change, 0, 2), 'D') && ! isset($this->files[$path]);

            if (! $isDeleted) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * The changed lines of the file; nothing for a file that is to be read whole.
     *
     * @param  string  $path
     * @return array{lines?: list<array{int, int}>}
     */
    private function linesOf(string $path): array
    {
        if (! isset($this->lines[$path])) {
            return [];
        }

        return ['lines' => $this->lines[$path]];
    }

    /**
     * The result a line of the script names; unavailable for none or an unknown one.
     *
     * @param  list<string>  $fields
     * @return SnapshotResult
     */
    private static function resultIn(array $fields): SnapshotResult
    {
        return Option::fromArraysValue($fields, 1)
            ->flatMap(static fn (string $value): Option => Option::fromValue(SnapshotResult::tryFrom($value)))
            ->getOrElse(SnapshotResult::Unavailable);
    }
}
