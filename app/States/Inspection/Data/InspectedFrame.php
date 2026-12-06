<?php

declare(strict_types=1);

namespace App\States\Inspection\Data;

use App\States\Engine\Enums\FrameLiveness;
use App\States\Engine\Enums\NoSubject;
use App\States\Frames\Frame;
use App\States\References\SubjectReference;
use App\States\StateLoading\StatePropertyAccess;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One frame as the inspector shows it, with the values its state saves; a frame about no subject shows a null subject.
 */
final class InspectedFrame extends Data
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $typeKey,
        public readonly InspectedSubject|null $subject,
        public readonly bool $isBottom,
        public readonly FrameLiveness $liveness,
        public readonly bool $isEffectiveTop,
        public readonly array $values,
    ) {}

    /**
     * The frame as stored, with whether a hook asks it and whether it is the stack's highest live frame.
     */
    public static function fromFrame(Frame $frame, Frame $effectiveTop): self
    {
        $subject = $frame->subject();

        $inspectedSubject = self::inspectedSubject($subject);

        $liveness = FrameLiveness::of($frame);
        $stateValues = StatePropertyAccess::of($frame->state);

        return new self(
            $frame->id,
            $frame->typeKey(),
            $inspectedSubject,
            $frame->isBottom(),
            $liveness,
            $frame->id === $effectiveTop->id,
            $stateValues,
        );
    }

    /**
     * The saved list of text of this name, such as the skills a reading state still waits for; none when it saves no
     * such list.
     *
     * @return list<string>
     */
    public function textList(string $name): array
    {
        $list = Option::fromArraysValue($this->values, $name)->getOrElse([]);

        if (is_array($list)) {
            $texts = array_filter($list, is_string(...));

            return array_values($texts);
        }

        return [];
    }

    private static function inspectedSubject(NoSubject|SubjectReference $subject): InspectedSubject|null
    {
        if (! $subject instanceof SubjectReference) {
            return null;
        }

        return new InspectedSubject($subject->id, $subject->runNumber);
    }
}
