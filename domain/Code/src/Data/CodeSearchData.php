<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Dto\ProjectQuestion;

/**
 * What a person looks for in the names or the text of the files, or whose usages they ask.
 */
final class CodeSearchData extends JournalData
{
    /**
     * @param  string  $handle  what the page calls this search, so it knows its answers from older ones
     * @param  string  $query  what was typed
     * @param  list<string>  $recent  the files visited last, the latest first
     * @param  Option<string>  $folder  the folder to stay in; none for the whole project
     * @param  Option<string>  $near  the folder the person is in, which goes first where two files answer as well
     * @param  Option<string>  $cursor  where the rows of an earlier answer ended
     * @param  bool  $withBuilt  whether dependencies and what is built are searched too
     * @param  bool  $again  whether the list is made anew
     * @param  bool  $inText  whether the text of the files is searched, not their names
     * @param  bool  $matchCase  whether capitals have to be the same
     * @param  bool  $wholeWords  whether the text stands as whole words
     * @param  int  $found  how many matching lines or places were sent so far
     * @param  Option<string>  $usagesOf  the file of the name whose usages are asked
     * @param  int  $line  the line of that name, counted from one
     * @param  int  $column  its place in the line, counted as a browser counts
     * @param  int  $choice  which of its meanings is asked
     * @param  Option<string>  $ending  how the names of the files a search for text reads end
     */
    public function __construct(
        public readonly string $handle,
        public readonly string $query,
        public readonly array $recent = [],
        public readonly Option $folder = new None(),
        public readonly Option $near = new None(),
        public readonly Option $cursor = new None(),
        public readonly bool $withBuilt = false,
        public readonly bool $again = false,
        public readonly bool $inText = false,
        public readonly bool $matchCase = false,
        public readonly bool $wholeWords = false,
        public readonly int $found = 0,
        public readonly Option $usagesOf = new None(),
        public readonly int $line = 0,
        public readonly int $column = 0,
        public readonly int $choice = 0,
        public readonly Option $ending = new None(),
    ) {}

    /**
     * The same search going on with the list it has.
     */
    public function goingOn(): self
    {
        return clone ($this, ['again' => false]);
    }

    /**
     * The search of the files going on where a slice ended, with what it found so far.
     */
    public function goingOnAt(string $cursor, int $found): self
    {
        return clone ($this, [
            'cursor' => new Some($cursor),
            'found' => $found,
        ]);
    }

    /**
     * The search as a question to the reader of the files.
     */
    public function question(): ProjectQuestion
    {
        foreach ($this->usagesOf as $file) {
            return ProjectQuestion::usagesAt(
                $this->handle,
                $file,
                $this->line,
                $this->column,
                $this->choice,
                $this->cursor,
            );
        }

        if ($this->inText) {
            return ProjectQuestion::textIn(
                $this->handle,
                $this->query,
                $this->folder,
                $this->cursor,
                $this->matchCase,
                $this->wholeWords,
                $this->withBuilt,
                $this->ending,
            );
        }

        return ProjectQuestion::names(
            $this->handle,
            $this->query,
            $this->recent,
            $this->folder,
            $this->near,
            $this->cursor,
            $this->withBuilt,
            $this->again,
        );
    }
}
