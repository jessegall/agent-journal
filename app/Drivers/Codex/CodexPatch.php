<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Codex\Dto\CodexPatchSegment;
use App\Drivers\HookPayload;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * The patch text of Codex's apply_patch tool: the files it changes, adds, deletes and moves.
 */
final readonly class CodexPatch
{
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
     * @param  list<string>  $lines  the lines of the patch; none for a tool given no patch
     */
    private function __construct(private array $lines) {}

    /**
     * The patch the tool of the hook was given.
     */
    public static function of(HookPayload $hook): self
    {
        return new self($hook->toolInputText(self::INPUT)->map(explode("\n", ?))->getOrElse([]));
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
        $segments = $this->segments();

        return array_map(static fn (CodexPatchSegment $segment): FileChangeData => $segment->change(), $segments);
    }

    /**
     * The part of the patch each file has, with its own lines.
     *
     * @return list<CodexPatchSegment>
     */
    private function segments(): array
    {
        $segments = [];

        foreach ($this->lines as $line) {
            $header = self::headerOf($line);

            foreach ($header as [$type, $path]) {
                $segments[] = new CodexPatchSegment($path, $type);
            }

            $isSegmentLine = $header->isEmpty() && $segments !== [];

            if ($isSegmentLine) {
                $segments[count($segments) - 1] = $segments[count($segments) - 1]->withLine($line);
            }
        }

        return $segments;
    }

    /**
     * The type and path a line opens a file's part with, also with spaces before it; none for any other line.
     *
     * @param  string  $line
     * @return Option<array{FileChangeType, string}>
     */
    private static function headerOf(string $line): Option
    {
        $header = Str::ltrim($line);

        foreach (self::FILE_HEADERS as $prefix => $type) {
            if (str_starts_with($header, $prefix)) {
                return new Some([$type, substr($header, strlen($prefix))]);
            }
        }

        return None::create();
    }
}
