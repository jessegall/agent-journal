<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Enums\SnapshotResult;

/**
 * The exact copy of a checkout a check reads: its head, each changed path, each file copied with its sha256, each file
 * left out and why, and how the copy ended; its digest pins the whole copy.
 */
final readonly class CheckoutSnapshot
{
    /**
     * @param  list<string>  $changes  each changed path after its Git status, such as "M  edited.php"
     * @param  array<string, string>  $files  the sha256 of each file copied, by its path
     * @param  array<string, string>  $denied  the reason each file was left out, by its path
     */
    private function __construct(
        public string $folder,
        public SnapshotResult $result,
        public string $head,
        public array $changes,
        public array $files,
        public array $denied,
    ) {}

    /**
     * The snapshot in the folder as the snapshot script printed it; unavailable when it printed no result.
     */
    public static function fromPrinted(string $folder, string $printed): self
    {
        $result = SnapshotResult::Unavailable;
        $head = 'none';
        $changes = [];
        $files = [];
        $denied = [];

        foreach (explode("\n", $printed) as $line) {
            $fields = explode("\t", $line);

            match ($fields[0]) {
                'head' => $head = $fields[1] ?? 'none',
                'change' => $changes[] = ($fields[1] ?? '').' '.($fields[2] ?? ''),
                'file' => $files[$fields[3] ?? ''] = $fields[1] ?? '',
                'denied' => $denied[$fields[2] ?? ''] = $fields[1] ?? '',
                'result' => $result = SnapshotResult::tryFrom($fields[1] ?? '') ?? SnapshotResult::Unavailable,
                default => null,
            };
        }

        return new self($folder, $result, $head, $changes, $result === SnapshotResult::Captured ? $files : [], $denied);
    }

    /**
     * The snapshot of a checkout that could not be taken at all.
     */
    public static function unavailable(string $folder): self
    {
        return new self($folder, SnapshotResult::Unavailable, 'none', [], [], []);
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
     * Whether the copy is whole and a check may read it.
     */
    public function isCaptured(): bool
    {
        return $this->result === SnapshotResult::Captured;
    }
}
