<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Enums\ProjectQuestionType;

/**
 * A question about the files of a project: what one folder or one file holds, which names answer a search, where a name
 * is used, or that some files changed.
 */
final class ProjectQuestion extends JournalDto
{
    /**
     * The version of the question about names; a reader that knows an earlier one answers that it is not able.
     */
    private const int NAMES_VERSION = 1;

    /**
     * The most bytes the recent files or the changed paths of one question take, as a question is small.
     */
    private const int PATHS_BYTES_MOST = 4_000;

    /**
     * @param  ProjectQuestionType  $type
     * @param  string  $path  the path from the project; for a search its handle, for changes the agent that made them
     * @param  Option<ProjectNamesSought>  $sought
     * @param  list<string>  $changed
     * @param  bool  $isLost  whether changes went unnoticed, so the list is made anew
     * @param  Option<ProjectTextSought>  $text
     * @param  Option<ProjectUsagesSought>  $usages
     */
    private function __construct(
        public readonly ProjectQuestionType $type,
        public readonly string $path,
        public readonly Option $sought = new None(),
        public readonly array $changed = [],
        public readonly bool $isLost = false,
        public readonly Option $text = new None(),
        public readonly Option $usages = new None(),
    ) {}

    /**
     * What the folder holds; the project itself with an empty path.
     */
    public static function folder(string $path): self
    {
        return new self(ProjectQuestionType::Folder, $path);
    }

    /**
     * What the file holds.
     */
    public static function file(string $path): self
    {
        return new self(ProjectQuestionType::File, $path);
    }

    /**
     * Which files have a name that answers what was typed; the handle names the search.
     *
     * @param  string  $handle
     * @param  string  $query
     * @param  list<string>  $recent
     * @param  Option<string>  $folder
     * @param  Option<string>  $near
     * @param  Option<string>  $cursor
     * @param  bool  $withBuilt
     * @param  bool  $again
     * @return self
     */
    public static function names(
        string $handle,
        string $query,
        array $recent = [],
        Option $folder = new None(),
        Option $near = new None(),
        Option $cursor = new None(),
        bool $withBuilt = false,
        bool $again = false,
    ): self {
        $sought = new ProjectNamesSought($query, $recent, $folder, $near, $cursor, $withBuilt, $again);

        return new self(ProjectQuestionType::Names, $handle, new Some($sought));
    }

    /**
     * The search the handle names, to answer it without asking anything.
     */
    public static function search(string $handle): self
    {
        return new self(ProjectQuestionType::Names, $handle);
    }

    /**
     * Which lines of the files hold a text; the handle names the search.
     *
     * @param  string  $handle
     * @param  string  $query
     * @param  Option<string>  $folder
     * @param  Option<string>  $cursor
     * @param  bool  $matchCase
     * @param  bool  $wholeWords
     * @param  bool  $withBuilt
     * @param  Option<string>  $ending
     * @return self
     */
    public static function textIn(
        string $handle,
        string $query,
        Option $folder = new None(),
        Option $cursor = new None(),
        bool $matchCase = false,
        bool $wholeWords = false,
        bool $withBuilt = false,
        Option $ending = new None(),
    ): self {
        $text = new ProjectTextSought($query, $folder, $cursor, $matchCase, $wholeWords, $withBuilt, $ending);

        return new self(ProjectQuestionType::Text, $handle, text: new Some($text));
    }

    /**
     * Where the name at a place of a file is declared and used; the handle names the search.
     *
     * @param  string  $handle
     * @param  string  $file
     * @param  int  $line
     * @param  int  $column
     * @param  int  $choice
     * @param  Option<string>  $cursor
     * @return self
     */
    public static function usagesAt(
        string $handle,
        string $file,
        int $line,
        int $column,
        int $choice = 0,
        Option $cursor = new None(),
    ): self {
        $usages = new ProjectUsagesSought($file, $line, $column, $choice, $cursor);

        return new self(ProjectQuestionType::Usages, $handle, usages: new Some($usages));
    }

    /**
     * That the files at these paths were written, renamed or removed; too many to say means the list is made anew.
     *
     * @param  string  $actorId
     * @param  list<string>  $paths
     * @return self
     */
    public static function changesOf(string $actorId, array $paths): self
    {
        if (array_sum(array_map(strlen(...), $paths)) > self::PATHS_BYTES_MOST) {
            return new self(ProjectQuestionType::Changed, $actorId, isLost: true);
        }

        return new self(ProjectQuestionType::Changed, $actorId, changed: $paths);
    }

    /**
     * The question as the program that reads the files takes it.
     *
     * @return array<string, mixed>
     */
    public function body(): array
    {
        foreach ($this->text as $text) {
            return $this->textBody($text);
        }

        foreach ($this->usages as $usages) {
            return $this->usagesBody($usages);
        }

        foreach ($this->sought as $sought) {
            return $this->namesBody($sought);
        }

        if ($this->type->is(ProjectQuestionType::Changed)) {
            return [
                'ask' => $this->type->value,
                'paths' => $this->changed,
                'is_lost' => $this->isLost,
            ];
        }

        return [
            'ask' => $this->type->value,
            'path' => $this->path,
        ];
    }

    /**
     * The question about names, with only as many recent files as fit.
     *
     * @param  ProjectNamesSought  $sought
     * @return array<string, mixed>
     */
    private function namesBody(ProjectNamesSought $sought): array
    {
        $recent = [];
        $bytes = 0;

        foreach ($sought->recent as $path) {
            $bytes += strlen($path);

            if ($bytes > self::PATHS_BYTES_MOST) {
                break;
            }

            $recent[] = $path;
        }

        $body = [
            'ask' => $this->type->value,
            'version' => self::NAMES_VERSION,
            'query' => $sought->query,
            'recent' => $recent,
            'with_built' => $sought->withBuilt,
            'again' => $sought->again,
        ];

        foreach ($sought->folder as $folder) {
            $body['folder'] = $folder;
        }

        foreach ($sought->near as $near) {
            $body['near'] = $near;
        }

        foreach ($sought->cursor as $cursor) {
            $body['cursor'] = $cursor;
        }

        return $body;
    }

    /**
     * The question about text.
     *
     * @param  ProjectTextSought  $sought
     * @return array<string, mixed>
     */
    private function textBody(ProjectTextSought $sought): array
    {
        $body = [
            'ask' => $this->type->value,
            'version' => self::NAMES_VERSION,
            'query' => $sought->query,
            'match_case' => $sought->matchCase,
            'whole_words' => $sought->wholeWords,
            'with_built' => $sought->withBuilt,
        ];

        foreach ($sought->ending as $ending) {
            $body['ending'] = $ending;
        }

        foreach ($sought->folder as $folder) {
            $body['folder'] = $folder;
        }

        foreach ($sought->cursor as $cursor) {
            $body['cursor'] = $cursor;
        }

        return $body;
    }

    /**
     * The question about usages.
     *
     * @param  ProjectUsagesSought  $sought
     * @return array<string, mixed>
     */
    private function usagesBody(ProjectUsagesSought $sought): array
    {
        $body = [
            'ask' => $this->type->value,
            'version' => self::NAMES_VERSION,
            'path' => $sought->file,
            'line' => $sought->line,
            'column' => $sought->column,
            'choice' => $sought->choice,
        ];

        foreach ($sought->cursor as $cursor) {
            $body['cursor'] = $cursor;
        }

        return $body;
    }
}
