<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Data\ProjectFileData;
use Domain\Projects\Data\ProjectFolderData;
use Domain\Projects\Data\ProjectNamesData;
use Domain\Projects\Data\ProjectTextData;
use Domain\Projects\Data\ProjectUsagesData;
use Domain\Projects\Enums\ProjectReadRefusal;

/**
 * What came back on a question about the files of a project: a folder, a file, the files a search found, or why none of
 * these is given.
 */
final class ProjectAnswer extends JournalDto
{
    /**
     * @param  Option<ProjectFolderData>  $folder
     * @param  Option<ProjectFileData>  $file
     * @param  Option<ProjectReadRefusal>  $refusal
     * @param  Option<ProjectReadRefusal>  $afterWaiting  the refusal once nobody waits any longer for a preparing one
     * @param  Option<ProjectNamesData>  $names
     * @param  Option<ProjectTextData>  $text
     * @param  Option<ProjectUsagesData>  $usages
     */
    private function __construct(
        public readonly Option $folder = new None(),
        public readonly Option $file = new None(),
        public readonly Option $refusal = new None(),
        public readonly Option $afterWaiting = new None(),
        public readonly Option $names = new None(),
        public readonly Option $text = new None(),
        public readonly Option $usages = new None(),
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
            is_array($said['names'] ?? null) => new self(names: new Some(ProjectNamesData::from($said['names']))),
            is_array($said['text'] ?? null) => new self(text: new Some(ProjectTextData::from($said['text']))),
            is_array($said['usages'] ?? null) => new self(usages: new Some(ProjectUsagesData::from($said['usages']))),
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
     * The answer while the program that reads the files starts, with the refusal for when it never does.
     */
    public static function preparing(ProjectReadRefusal $afterWaiting): self
    {
        return new self(refusal: new Some(ProjectReadRefusal::Preparing), afterWaiting: new Some($afterWaiting));
    }

    /**
     * The answer to a search from a reader that knows no such question, which it calls malformed: it is not able.
     */
    public function toQuestion(ProjectQuestion $question): self
    {
        $isUnknown = $this->refusal->filter(ProjectReadRefusal::Malformed->is(...))->isDefined();

        if ($isUnknown && $question->type->isSearch()) {
            return self::refused(ProjectReadRefusal::NotAble);
        }

        return $this;
    }

    /**
     * Whether the program that reads the files is still on its way, so the same question can be answered soon.
     */
    public function isPreparing(): bool
    {
        return $this->refusal->filter(ProjectReadRefusal::Preparing->is(...))->isDefined();
    }

    /**
     * Whether the service that reaches the program is down, so the same question can be answered once it is back.
     */
    public function isServiceUnreachable(): bool
    {
        return $this->refusal->filter(ProjectReadRefusal::ServiceUnreachable->is(...))->isDefined();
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
