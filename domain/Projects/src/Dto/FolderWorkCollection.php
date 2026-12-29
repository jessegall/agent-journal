<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Closure;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Enums\FolderWorkStatus;

/**
 * The commands of agents for one machine, in the order they were added.
 */
final class FolderWorkCollection extends JournalDto
{
    /**
     * @param  list<FolderWorkData>  $works
     */
    public function __construct(public readonly array $works) {}

    /**
     * The list with the command at its end.
     */
    public function withWork(FolderWorkData $work): self
    {
        return new self([...$this->works, $work]);
    }

    /**
     * The list once its machine went away.
     */
    public function left(): self
    {
        $works = array_map(static fn (FolderWorkData $work): FolderWorkData => $work->left(), $this->works);

        return new self($works);
    }

    /**
     * The list with its next waiting command taken. The machine runs one at a time, so the end of one it took before is
     * lost.
     */
    public function withNextTaken(): self
    {
        $works = [];
        $isTaken = false;

        foreach ($this->works as $work) {
            $isNext = ! $isTaken && $work->status->is(FolderWorkStatus::Waiting);
            $isTaken = $isTaken || $isNext;

            $works[] = match (true) {
                $isNext => $work->taken(),
                $work->status->is(FolderWorkStatus::Running) => $work->left(),
                default => $work,
            };
        }

        return new self($works);
    }

    /**
     * The list with the one command changed, when it is in it.
     *
     * @param  string  $workId
     * @param  Closure(FolderWorkData): FolderWorkData  $change
     * @return self
     */
    public function withChanged(string $workId, Closure $change): self
    {
        $works = $this->works;

        foreach ($works as $index => $work) {
            if ($work->id === $workId) {
                $works[$index] = $change($work);
            }
        }

        return new self($works);
    }

    /**
     * The ids of the commands that are over here and were not in the list as it was before.
     *
     * @param  self  $before
     * @return list<string>
     */
    public function idsOverSince(self $before): array
    {
        return array_values(array_diff($this->overIds(), $before->overIds()));
    }

    /**
     * The command of the id; none when it is not in the list.
     *
     * @param  string  $workId
     * @return Option<FolderWorkData>
     */
    public function find(string $workId): Option
    {
        $found = array_find($this->works, static fn (FolderWorkData $work): bool => $work->id === $workId);

        return Option::fromValue($found);
    }

    /**
     * The command the machine runs now; none while it runs none.
     *
     * @return Option<FolderWorkData>
     */
    public function running(): Option
    {
        return Option::fromValue(array_find($this->works, self::isRunning(...)));
    }

    /**
     * The ids of the commands that are over.
     *
     * @return list<string>
     */
    private function overIds(): array
    {
        $over = array_filter($this->works, static fn (FolderWorkData $work): bool => $work->isOver());

        return array_column($over, 'id');
    }

    /**
     * Whether the machine runs the command.
     */
    private static function isRunning(FolderWorkData $work): bool
    {
        return $work->status->is(FolderWorkStatus::Running);
    }
}
