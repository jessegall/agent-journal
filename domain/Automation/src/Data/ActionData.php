<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The stored action key, input values and recipient selected for an automation.
 */
final class ActionData extends JournalData
{
    /**
     * @param  string  $key
     * @param  array<string, string>  $input
     * @param  string  $recipientId
     */
    public function __construct(
        public readonly string $key,
        public readonly array $input,
        #[Ulid]
        public readonly string $recipientId,
    ) {}

    /**
     * The action selected for the given recipient.
     */
    public static function chosenFor(string $recipientId, ChosenActionData $choice): self
    {
        return new self($choice->key, $choice->input, $recipientId);
    }

    /**
     * Preserves the previous recipient when the action key matches.
     */
    public function replacing(self $before): self
    {
        if ($before->key !== $this->key) {
            return $this;
        }

        return new self($this->key, $this->input, $before->recipientId);
    }

    /**
     * Whether both definitions do the same work for the same recipient.
     */
    public function isSameAs(self $other): bool
    {
        $input = $this->input;
        $otherInput = $other->input;

        ksort($input);
        ksort($otherInput);

        return $this->key === $other->key && $this->recipientId === $other->recipientId && $input === $otherInput;
    }
}
