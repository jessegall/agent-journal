<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\JsonLine;

/**
 * One event Claude wrote in stream-json mode, read by the questions the run asks of it.
 */
final readonly class StreamJsonEvent
{
    private const string TYPE = 'type';

    private const string TEXT_BLOCK = 'text';

    private const string TEXT = 'text';

    private const string MESSAGE = 'message';

    private const string CONTENT = 'content';

    private const string IS_ERROR = 'is_error';

    private const string RESULT = 'result';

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
     * Whether the event is the turn's result.
     */
    public function isResult(): bool
    {
        return $this->is(StreamJsonEventType::Result);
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
     * The text of the turn's result.
     */
    public function resultText(): string
    {
        return $this->line->text(self::RESULT);
    }
}
