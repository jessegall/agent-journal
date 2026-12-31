<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Dto;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Lines\Enums\Action;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A shell line as Rust read it: how far it could be read, the segments it is made of, in order, and what it does.
 */
final class ShellLine extends JournalData
{
    /**
     * @param  string  $source
     * @param  LineOutcome  $outcome
     * @param  list<CommandSegment>  $segments
     * @param  list<Redirect>  $compoundRedirects  the redirects of its subshells and groups
     * @param  list<Action>  $actions  everything it does
     * @param  bool  $isKnown  whether everything it does is known
     * @param  bool  $isReadOnly  whether it is proven that it leaves every file as it is
     * @param  bool  $changesFiles  whether it changes a file outside the temporary folders, or may do so
     * @param  bool  $isSingleCommand  whether it is one command, with nothing around it
     * @param  bool  $hasTokens  whether it holds a secret
     * @param  list<string>  $unfilledTokens  the secrets in it whose value cannot be filled in as it runs
     * @param  bool  $changesFilesInContainer  the same as changesFiles for an agent in its own container
     */
    public function __construct(
        public readonly string $source,
        public readonly LineOutcome $outcome,
        #[DataCollectionOf(CommandSegment::class)]
        public readonly array $segments,
        #[DataCollectionOf(Redirect::class)]
        public readonly array $compoundRedirects,
        public readonly array $actions,
        public readonly bool $isKnown,
        public readonly bool $isReadOnly,
        public readonly bool $changesFiles,
        public readonly bool $isSingleCommand,
        public readonly bool $hasTokens,
        public readonly array $unfilledTokens,
        public readonly bool $changesFilesInContainer = true,
    ) {}

    /**
     * Whether it changes a file outside the temporary folders, or may do so, where the agent runs. In its own container
     * a request to its own program changes none.
     */
    public function changesFilesWhere(bool $isContained): bool
    {
        if ($isContained) {
            return $this->changesFilesInContainer;
        }

        return $this->changesFiles;
    }

    /**
     * The line with these segments in the place of its own.
     *
     * @param  list<CommandSegment>  $segments
     * @return self
     */
    public function withSegments(array $segments): self
    {
        return clone ($this, ['segments' => $segments]);
    }

    /**
     * The line with these redirects after its subshells and groups.
     *
     * @param  list<Redirect>  $redirects
     * @return self
     */
    public function withCompoundRedirects(array $redirects): self
    {
        return clone ($this, ['compoundRedirects' => $redirects]);
    }

    /**
     * The text of the line a segment covers.
     */
    public function textOf(CommandSegment $segment): string
    {
        return $segment->span->slice($this->source);
    }

    /**
     * Whether the line itself defines a function of that name, such as wait_for() { ... }.
     */
    public function definesFunction(string $name): bool
    {
        $quoted = preg_quote($name, '/');

        return preg_match("/(?<![\\w.\\/-]){$quoted}\\s*\\(\\s*\\)/", $this->source) === 1;
    }

    /**
     * The commands of the line without a rule, by their shape; the line's own functions are left out.
     *
     * @return array<string, string>
     */
    public function unknownCommands(): array
    {
        $unknown = [];

        foreach ($this->segments as $segment) {
            $isOwnFunction = $segment->programName()->filter($this->definesFunction(...))->isDefined();

            if ($isOwnFunction || ! $segment->does->isUnknownToRules()) {
                continue;
            }

            $text = $this->textOf($segment);

            $unknown[$segment->shape->getOrElse($text)] = $text;
        }

        return $unknown;
    }
}
