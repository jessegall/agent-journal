<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Data\ProjectFileData;
use Domain\Projects\Data\ProjectFolderData;
use Domain\Projects\Enums\ProjectReadRefusal;

/**
 * What came back on a question about the files of a project: a folder, a file, or why neither is given.
 */
final class ProjectAnswer extends JournalDto
{
    /**
     * @param  Option<ProjectFolderData>  $folder
     * @param  Option<ProjectFileData>  $file
     * @param  Option<ProjectReadRefusal>  $refusal
     */
    private function __construct(
        public readonly Option $folder = new None(),
        public readonly Option $file = new None(),
        public readonly Option $refusal = new None(),
    ) {}

    /**
     * The answer as the program that reads the files sent it; one that says nothing known counts as unreadable.
     */
    public static function fromReply(string $reply): self
    {
        $said = json_decode($reply, associative: true);

        return self::fromSaid(is_array($said) ? $said : []);
    }

    /**
     * The answer the values say.
     *
     * @param  array<array-key, mixed>  $said
     * @return self
     */
    private static function fromSaid(array $said): self
    {
        return match (true) {
            is_array($said['folder'] ?? null) => new self(folder: new Some(ProjectFolderData::from($said['folder']))),
            is_array($said['file'] ?? null) => new self(file: new Some(ProjectFileData::from($said['file']))),
            default => self::refusedFor($said['refused'] ?? null),
        };
    }

    /**
     * The answer that gives nothing, with why.
     */
    public static function refused(ProjectReadRefusal $refusal): self
    {
        return new self(refusal: new Some($refusal));
    }

    /**
     * Whether the program that reads the files is still on its way, so the same question can be answered soon.
     */
    public function isPreparing(): bool
    {
        return $this->refusal->filter(ProjectReadRefusal::Preparing->is(...))->isDefined();
    }

    /**
     * The answer that gives nothing, for the reason the program wrote.
     */
    private static function refusedFor(mixed $reason): self
    {
        $known = is_string($reason) ? ProjectReadRefusal::tryFrom($reason) : null;

        return self::refused($known ?? ProjectReadRefusal::Unreadable);
    }
}
