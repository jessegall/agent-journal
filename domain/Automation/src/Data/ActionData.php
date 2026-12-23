<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;

/**
 * What an automation does, as it is kept: the key of the action, the values it does it with, and the person it is for,
 * fixed when it was chosen.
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
        public readonly string $recipientId,
    ) {}

    /**
     * The choice, for the person given.
     */
    public static function chosenFor(string $recipientId, ChosenActionData $choice): self
    {
        return new self($choice->key, $choice->input, $recipientId);
    }

    /**
     * This action in the place of the one before: the same action stays for the person it was for.
     */
    public function inPlaceOf(self $before): self
    {
        if ($before->key !== $this->key) {
            return $this;
        }

        return new self($this->key, $this->input, $before->recipientId);
    }

    /** Whether both definitions do the same work for the same recipient. */
    public function isSameAs(self $other): bool
    {
        $input = $this->input;
        $otherInput = $other->input;

        ksort($input);
        ksort($otherInput);

        return $this->key === $other->key && $this->recipientId === $other->recipientId && $input === $otherInput;
    }
}
