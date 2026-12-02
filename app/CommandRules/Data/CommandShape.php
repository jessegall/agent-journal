<?php

declare(strict_types=1);

namespace App\CommandRules\Data;

use App\Processes\Enums\ReviewLimit;
use Spatie\LaravelData\Dto;

/**
 * A command's shape: its program and subcommand with every value replaced by a typed slot, the only form of a command
 * an agent is ever shown for classification.
 */
final class CommandShape extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $program,
        public readonly string $subcommand,
        public readonly string $text,
    ) {}

    public function length(): int
    {
        return mb_strlen($this->text);
    }

    /**
     * Whether the shape is too long to send to an agent, so its command stays unclassified.
     */
    public function isTooLongForReview(): bool
    {
        return ReviewLimit::ShapeCharacters->isPassedBy($this->length());
    }

    /**
     * The refusal for a command whose shape is too long to review, naming the limit so the agent can split it.
     */
    public function refusal(): string
    {
        $limit = ReviewLimit::ShapeCharacters->label();

        return sprintf(
            "This command's shape is %s characters, past the %s an agent may be sent for classification: split it into shorter commands.",
            $this->length(),
            $limit,
        );
    }
}
