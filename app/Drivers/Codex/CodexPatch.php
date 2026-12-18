<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\HookPayload;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The patch text of Codex's apply_patch tool: the files it changes, adds, deletes and moves.
 */
final readonly class CodexPatch
{
    /**
     * The input.
     */
    private const string INPUT = 'command';

    /**
     * The headers that open a file's part of the patch, by what happens to the file.
     */
    private const array FILE_HEADERS = [
        '*** Add File: ' => FileChangeType::Create,
        '*** Update File: ' => FileChangeType::Update,
        '*** Delete File: ' => FileChangeType::Delete,
    ];

    /**
     * The move header.
     */
    private const string MOVE_HEADER = '*** Move to: ';

    /**
     * @param  list<string>  $lines  the lines of the patch; none for a tool given no patch
     */
    private function __construct(private array $lines) {}

    /**
     * The patch the tool of the hook was given.
     */
    public static function of(HookPayload $hook): self
    {
        $patch = $hook->toolInputText(self::INPUT);
        $lines = $patch->map(static fn (string $text): array => explode("\n", $text))->getOrElse([]);

        return new self($lines);
    }

    /**
     * Every file the patch touches: each one it changes, and the one a moved file came from.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        $paths = [];

        foreach ($this->changes() as $change) {
            $paths[] = $change->path;

            foreach ($change->movedFromPath() as $movedFrom) {
                $paths[] = $movedFrom;
            }
        }

        return $paths;
    }

    /**
     * Each file the patch changes, with its rows.
     *
     * @return list<FileChangeData>
     */
    public function changes(): array
    {
        return array_map(self::changeOfSegment(...), $this->segments());
    }

    /**
     * The part of the patch each file has, with its own lines.
     *
     * @return list<array{path: string, type: FileChangeType, movedTo: Option<string>, lines: list<string>}>
     */
    private function segments(): array
    {
        $segments = [];

        foreach ($this->lines as $line) {
            $header = self::headerOf($line);

            foreach ($header as [$type, $path]) {
                $segments[] = [
                    'path' => $path,
                    'type' => $type,
                    'movedTo' => None::create(),
                    'lines' => [],
                ];
            }

            $isSegmentLine = $header->isEmpty() && $segments !== [];

            if ($isSegmentLine) {
                $segments[count($segments) - 1] = self::withLine($segments[count($segments) - 1], $line);
            }
        }

        return $segments;
    }

    /**
     * The type and path a line opens a file's part with; none for any other line.
     *
     * @param  string  $line
     * @return Option<array{FileChangeType, string}>
     */
    private static function headerOf(string $line): Option
    {
        foreach (self::FILE_HEADERS as $prefix => $type) {
            if (str_starts_with($line, $prefix)) {
                return new Some([$type, substr($line, strlen($prefix))]);
            }
        }

        return None::create();
    }

    /**
     * The file's part with one more line: the path it moves to, or a changed or kept line.
     *
     * @param  array{path: string, type: FileChangeType, movedTo: Option<string>, lines: list<string>}  $segment
     * @param  string  $line
     * @return array{path: string, type: FileChangeType, movedTo: Option<string>, lines: list<string>}
     */
    private static function withLine(array $segment, string $line): array
    {
        if (str_starts_with($line, self::MOVE_HEADER)) {
            $segment['movedTo'] = new Some(substr($line, strlen(self::MOVE_HEADER)));

            return $segment;
        }

        $isItem = in_array(substr($line, 0, 1), ['+', '-', ' '], true);

        if ($isItem) {
            $segment['lines'][] = $line;
        }

        return $segment;
    }

    /**
     * The change one file's part of the patch makes.
     *
     * @param  array{path: string, type: FileChangeType, movedTo: Option<string>, lines: list<string>}  $segment
     * @return FileChangeData
     */
    private static function changeOfSegment(array $segment): FileChangeData
    {
        $items = array_values(FileChangeEntryData::collect($segment['lines']));

        foreach ($segment['movedTo'] as $movedTo) {
            return FileChangeData::ofEntries($movedTo, FileChangeType::Move, $items, $segment['path']);
        }

        return FileChangeData::ofEntries($segment['path'], $segment['type'], $items);
    }
}
