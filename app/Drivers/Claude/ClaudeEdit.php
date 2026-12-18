<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Engine\Options\Option;

/**
 * What Claude's edit tool answered in its finished hook call: the file it changed, whether it made the file, and the
 * lines of its patch.
 */
final readonly class ClaudeEdit
{
    /**
     * The field of the hook that holds the tool's answer.
     */
    private const string TOOL_RESPONSE = 'tool_response';

    /**
     * The field of the answer that names the changed file.
     */
    private const string FILE_PATH = 'filePath';

    /**
     * The field of the answer that holds the patch's hunks.
     */
    private const string PATCH = 'structuredPatch';

    /**
     * The field of a hunk that holds its lines.
     */
    private const string PATCH_LINES = 'lines';

    /**
     * The field of the answer that says what happened to the file.
     */
    private const string CHANGE_TYPE = 'type';

    /**
     * The change type of a file the tool made.
     */
    private const string CREATED = 'create';

    /**
     * The field of the answer that holds a made file's text.
     */
    private const string CONTENT = 'content';

    private function __construct(private JsonLine $line) {}

    /**
     * The edit the hook payload answers with.
     *
     * @param  array<string, mixed>  $payload
     * @return self
     */
    public static function of(array $payload): self
    {
        return new self(JsonLine::fromArray($payload));
    }

    /**
     * The path of the file the tool changed; none when its answer names none.
     *
     * @return Option<string>
     */
    public function filePath(): Option
    {
        return $this->line->text(self::TOOL_RESPONSE, self::FILE_PATH);
    }

    /**
     * Whether the tool made the file.
     */
    public function isCreatedFile(): bool
    {
        return $this->line->isTextAt(self::CREATED, self::TOOL_RESPONSE, self::CHANGE_TYPE);
    }

    /**
     * The lines of the patch, each starting with + for an added line, - for a removed one or a space for one that
     * stayed; a file the tool made is all added lines; none when it answered no change.
     *
     * @return list<string>
     */
    public function patchLines(): array
    {
        if ($this->isCreatedFile()) {
            return $this->createdLines();
        }

        $lines = [];

        foreach ($this->line->entries(self::TOOL_RESPONSE, self::PATCH) as $hunk) {
            $lines = [
                ...$lines,
                ...$hunk->texts(self::PATCH_LINES),
            ];
        }

        return $lines;
    }

    /**
     * The text of the file the tool made, as added lines.
     *
     * @return list<string>
     */
    private function createdLines(): array
    {
        $content = $this->line->text(self::TOOL_RESPONSE, self::CONTENT);
        $lines = $content->map(self::linesOf(...))->getOrElse([]);

        return array_map(static fn (string $line): string => "+{$line}", $lines);
    }

    /**
     * The lines of a text, without the line break after the last one.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function linesOf(string $text): array
    {
        return explode("\n", rtrim($text, "\n"));
    }
}
