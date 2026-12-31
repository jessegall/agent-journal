<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The stored action key, input values and recipient selected for an automation.
 */
final class ActionData extends JournalData
{
    /**
     * The texts of an action that can hold what a check printed.
     */
    private const array FIELDS_WITH_OUTPUT = ['text', 'title', 'brief', 'work', 'role'];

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

        return self::from([
            'key' => $this->key,
            'input' => $this->input,
            'recipientId' => $before->recipientId,
        ]);
    }

    /**
     * The action with what a check printed in each text that has room for it.
     */
    public function withOutput(string $output): self
    {
        $input = $this->input;

        foreach (array_intersect_key($input, array_flip(self::FIELDS_WITH_OUTPUT)) as $field => $text) {
            $input[$field] = str_replace('{output}', $output, $text);
        }

        return self::from([
            'key' => $this->key,
            'input' => $input,
            'recipientId' => $this->recipientId,
        ]);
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

    /**
     * The value of the input field; none when none was given.
     *
     * @param  string  $field
     * @return Option<string>
     */
    public function inputOf(string $field): Option
    {
        return Option::fromArraysValue($this->input, $field);
    }
}
