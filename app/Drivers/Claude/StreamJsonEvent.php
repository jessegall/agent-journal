<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;
use App\Engine\Options\Option;

/**
 * One event Claude wrote in stream-json mode, read by the questions the run puts to it.
 */
final readonly class StreamJsonEvent
{
    /**
     * The type.
     */
    private const string TYPE = 'type';

    /**
     * The text block.
     */
    private const string TEXT_BLOCK = 'text';

    /**
     * The text.
     */
    private const string TEXT = 'text';

    /**
     * The message.
     */
    private const string MESSAGE = 'message';

    /**
     * The content.
     */
    private const string CONTENT = 'content';

    /**
     * The is error.
     */
    private const string IS_ERROR = 'is_error';

    /**
     * The result.
     */
    private const string RESULT = 'result';

    /**
     * The origin.
     */
    private const string ORIGIN = 'origin';

    /**
     * The usage.
     */
    private const string USAGE = 'usage';

    /**
     * The token counts of a result's usage that add up to the tokens its turn used.
     */
    private const array USED_TOKENS = [
        'input_tokens',
        'cache_creation_input_tokens',
        'cache_read_input_tokens',
        'output_tokens',
    ];

    /**
     * The origin type.
     */
    private const string ORIGIN_TYPE = 'kind';

    public function __construct(private JsonLine $line) {}

    /**
     * Makes an event from one line.
     */
    public static function of(JsonLine $line): self
    {
        return new self($line);
    }

    /**
     * Whether the event is of this type.
     */
    public function is(StreamJsonEventType $type): bool
    {
        return $this->line->text(self::TYPE) === $type->value;
    }

    /**
     * Whether the event is the assistant speaking.
     */
    public function isAssistant(): bool
    {
        return $this->is(StreamJsonEventType::Assistant);
    }

    /**
     * Whether the event is the result of the turn the journal requested. A turn Claude starts by itself, to note that a
     * command in the background ended, names its origin.
     */
    public function isResult(): bool
    {
        $hasOrigin = Option::fromText($this->line->text(self::ORIGIN, self::ORIGIN_TYPE))->isDefined();

        return $this->is(StreamJsonEventType::Result) && ! $hasOrigin;
    }

    /**
     * Whether the event ends the wait for one of this type.
     */
    public function ends(StreamJsonEventType $type): bool
    {
        if ($type->is(StreamJsonEventType::Result)) {
            return $this->isResult();
        }

        return $this->is($type);
    }

    /**
     * The text blocks of an assistant event, in order.
     *
     * @return list<string>
     */
    public function assistantTexts(): array
    {
        $texts = [];

        foreach ($this->line->entries(self::MESSAGE, self::CONTENT) as $block) {
            if ($block->text(self::TYPE) === self::TEXT_BLOCK) {
                $texts[] = $block->text(self::TEXT);
            }
        }

        return $texts;
    }

    /**
     * Whether the turn's result is an error.
     */
    public function isError(): bool
    {
        return $this->line->isTrue(self::IS_ERROR);
    }

    /**
     * The tokens the result's turn used: its input, read and written cache, and output.
     */
    public function usedTokens(): int
    {
        $counts = array_map($this->usageCount(...), self::USED_TOKENS);

        return array_sum($counts);
    }

    /**
     * One count of the result's usage.
     */
    private function usageCount(string $name): int
    {
        return $this->line->number(self::USAGE, $name);
    }

    /**
     * The text of the turn's result.
     */
    public function resultText(): string
    {
        return $this->line->text(self::RESULT);
    }
}
