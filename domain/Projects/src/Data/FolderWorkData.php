<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\FolderWorkStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * One command of an agent for a folder on the user's machine, with the input it reads.
 */
final class FolderWorkData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $command
     * @param  FolderWorkStatus  $status
     * @param  bool  $isStopped  whether it has to end
     * @param  Option<int>  $exitCode
     * @param  Option<string>  $input  as base64, as it may hold any character
     * @param  bool  $folderMissing  the machine found no usable project folder
     * @param  bool  $isGitTamed  whether a repository the command made lost what could have Git run a program there
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $command,
        public readonly FolderWorkStatus $status = FolderWorkStatus::Waiting,
        public readonly bool $isStopped = false,
        public readonly Option $exitCode = new None(),
        public readonly Option $input = new None(),
        public readonly bool $folderMissing = false,
        public readonly bool $isGitTamed = false,
    ) {}

    /**
     * The command once the machine took it.
     */
    public function taken(): self
    {
        return $this->withStatus(FolderWorkStatus::Running);
    }

    /**
     * The command once its machine went away: one that waited is never run, and the end of one that ran is unknown.
     */
    public function left(): self
    {
        return match ($this->status) {
            FolderWorkStatus::Waiting => $this->withStatus(FolderWorkStatus::NotRun),
            FolderWorkStatus::Running => $this->withStatus(FolderWorkStatus::Unknown),
            default => $this,
        };
    }

    /**
     * The command with its end, also when that came in late.
     */
    public function ended(int $exitCode, bool $folderMissing = false, bool $isGitTamed = false): self
    {
        return self::from([
            ...$this->toArray(),
            'status' => FolderWorkStatus::Ended,
            'exitCode' => $exitCode,
            'folderMissing' => $folderMissing,
            'isGitTamed' => $isGitTamed,
        ]);
    }

    /**
     * The command once it is marked to be ended: one that still waited is never run.
     */
    public function stopped(): self
    {
        $status = $this->status->is(FolderWorkStatus::Waiting) ? FolderWorkStatus::NotRun : $this->status;

        return self::from([
            ...$this->toArray(),
            'status' => $status,
            'isStopped' => true,
        ]);
    }

    /**
     * The command once nobody waits for it any more: one that did not start is never run, one that runs goes on.
     */
    public function withdrawn(): self
    {
        return $this->status->is(FolderWorkStatus::Waiting) ? $this->stopped() : $this;
    }

    /**
     * Whether nothing more happens to it.
     */
    public function isOver(): bool
    {
        return $this->status->isNotOneOf(FolderWorkStatus::Waiting, FolderWorkStatus::Running);
    }

    /**
     * The command in another status.
     */
    private function withStatus(FolderWorkStatus $status): self
    {
        return self::from([
            ...$this->toArray(),
            'status' => $status,
        ]);
    }
}
