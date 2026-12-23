<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;

/**
 * What one segment of a shell line does: the program it runs, its actions, the tools it is, and why it is not known
 * when it is not.
 */
final class SegmentClassification extends JournalDto
{
    /**
     * @param  Option<string>  $program
     * @param  list<Action>  $actions
     * @param  list<UnresolvedReason>  $unresolved
     * @param  list<string>  $tools
     * @param  ReadOnlyProof  $onlyReads  how sure it is that it leaves every file as it is
     */
    public function __construct(
        public readonly Option $program,
        public readonly array $actions,
        public readonly array $unresolved,
        public readonly array $tools,
        public readonly ReadOnlyProof $onlyReads = ReadOnlyProof::Unproven,
    ) {}

    /**
     * A segment of a program a rule describes.
     *
     * @param  string  $program
     * @param  list<Action>  $actions
     * @param  list<string>  $tools
     * @return self
     */
    public static function known(string $program, array $actions, array $tools = []): self
    {
        return new self(new Some($program), $actions, [], $tools);
    }

    /**
     * A segment of a program that is not known for this reason.
     */
    public static function unknown(string $program, UnresolvedReason $reason): self
    {
        return new self(new Some($program), [], [$reason], []);
    }

    /**
     * A segment whose program is not written out, which is not known for this reason.
     */
    public static function unknownWithoutProgram(UnresolvedReason $reason): self
    {
        return new self(None::create(), [], [$reason], []);
    }

    /**
     * A segment that runs no program.
     */
    public static function withoutProgram(): self
    {
        return new self(None::create(), [], [], [], ReadOnlyProof::Always);
    }

    /**
     * This segment with these reasons added after its own.
     *
     * @param  list<UnresolvedReason>  $unresolved
     * @return self
     */
    public function withUnresolved(array $unresolved): self
    {
        return clone ($this, ['unresolved' => [...$this->unresolved, ...$unresolved]]);
    }

    /**
     * This segment with what the segments it runs do: their actions, reasons and tools join its own.
     *
     * @param  list<self>  $children
     * @return self
     */
    public function withChildren(array $children): self
    {
        $actions = $this->actions;
        $unresolved = $this->unresolved;
        $tools = $this->tools;

        foreach ($children as $child) {
            array_push($actions, ...$child->actions);
            array_push($unresolved, ...$child->unresolved);
            array_push($tools, ...$child->tools);
        }

        return new self($this->program, $actions, $unresolved, $tools, $this->leastProofWith($children));
    }

    /**
     * This segment without tools, as the segment of a shell that runs a line is.
     */
    public function withoutTools(): self
    {
        return clone ($this, ['tools' => []]);
    }

    /**
     * This segment, as sure as given that it leaves every file as it is.
     */
    public function withOnlyReads(ReadOnlyProof $onlyReads): self
    {
        return clone ($this, ['onlyReads' => $onlyReads]);
    }

    /**
     * Whether nothing about the segment is unresolved.
     */
    public function isKnown(): bool
    {
        return $this->unresolved === [];
    }

    /**
     * Whether it is proven that the segment leaves every file as it is.
     */
    public function isReadOnly(): bool
    {
        return $this->isKnown() && $this->onlyReads->isNot(ReadOnlyProof::Unproven);
    }

    /**
     * How sure it is that this segment and the segments in it all leave every file as it is.
     *
     * @param  list<SegmentClassification>  $children
     * @return ReadOnlyProof
     */
    private function leastProofWith(array $children): ReadOnlyProof
    {
        return $this->onlyReads->leastSureWith(...array_column($children, 'onlyReads'));
    }
}
