<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Dto\ProjectQuestion;

/**
 * What a person looks for in the names or the text of the files.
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
     * @param  int  $found  how many matching lines were sent so far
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
    ) {}

    /**
     * The same search going on with the list it has.
     */
    public function goingOn(): self
    {
        return clone ($this, ['again' => false]);
    }

    /**
     * The search for text going on where a slice ended, with what it found so far.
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
        if ($this->inText) {
            return ProjectQuestion::textIn(
                $this->handle,
                $this->query,
                $this->folder,
                $this->cursor,
                $this->matchCase,
                $this->wholeWords,
                $this->withBuilt,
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
