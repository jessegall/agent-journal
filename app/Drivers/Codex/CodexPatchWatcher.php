<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\HookPayload;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The file watcher of Codex running on the user's own machine: the files an apply_patch call changed, read from the
 * patch text it was given, as Codex has no hook for file changes.
 */
final readonly class CodexPatchWatcher implements FileWatcher
{
    private const string FINISHED = 'PostToolUse';

    private const string PATCH_INPUT = 'command';

    /**
     * The headers that open a file's part of the patch, by what happens to the file.
     */
    private const array FILE_HEADERS = [
        '*** Add File: ' => FileChangeType::Create,
        '*** Update File: ' => FileChangeType::Update,
        '*** Delete File: ' => FileChangeType::Delete,
    ];

    private const string MOVE_HEADER = '*** Move to: ';

    public function changesOf(HookCall $call): array
    {
        $isFinishedPatch = $call->event === self::FINISHED && $call->toolType === ToolType::Write;

        if (! $isFinishedPatch) {
            return [];
        }

        $patch = HookPayload::fromArray($call->payload)->toolInputText(self::PATCH_INPUT);

        return self::changesOfPatch($patch);
    }

    /**
     * Each file the patch text changes, with its rows.
     *
     * @return list<FileChangeData>
     */
    private static function changesOfPatch(string $patch): array
    {
        $segments = [];

        foreach (explode("\n", $patch) as $line) {
            $header = self::headerOf($line);

            foreach ($header as [$type, $path]) {
                $segments[] = [
                    'path' => $path,
                    'type' => $type,
                    'movedTo' => '',
                    'lines' => [],
                ];
            }

            $isSegmentLine = $header->isEmpty() && $segments !== [];

            if ($isSegmentLine) {
                $segments[count($segments) - 1] = self::withLine($segments[count($segments) - 1], $line);
            }
        }

        return array_map(self::changeOfSegment(...), $segments);
    }

    /**
     * The type and path a line opens a file's part with; none for any other line.
     *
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
     * @param  array{path: string, type: FileChangeType, movedTo: string, lines: list<string>}  $segment
     * @return array{path: string, type: FileChangeType, movedTo: string, lines: list<string>}
     */
    private static function withLine(array $segment, string $line): array
    {
        if (str_starts_with($line, self::MOVE_HEADER)) {
            $segment['movedTo'] = substr($line, strlen(self::MOVE_HEADER));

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
     * @param  array{path: string, type: FileChangeType, movedTo: string, lines: list<string>}  $segment
     * @return FileChangeData
     */
    private static function changeOfSegment(array $segment): FileChangeData
    {
        $items = array_values(FileChangeEntryData::collect($segment['lines']));
        $isMoved = $segment['movedTo'] !== '';

        if ($isMoved) {
            return FileChangeData::ofEntries($segment['movedTo'], FileChangeType::Move, $items, $segment['path']);
        }

        return FileChangeData::ofEntries($segment['path'], $segment['type'], $items);
    }
}
