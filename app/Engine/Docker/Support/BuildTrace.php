<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Support\Protobuf\ProtobufField;
use App\Engine\Docker\Support\Protobuf\ProtobufReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What one progress message of the newer builder says: the steps it starts, what they print and the error that fails
 * one. The message is Docker's base64 text of a protobuf StatusResponse; only the fields the journal shows are read.
 */
final readonly class BuildTrace
{
    /**
     * The vertexes.
     */
    private const int VERTEXES = 1;

    /**
     * The logs.
     */
    private const int LOGS = 3;

    /**
     * The vertex name.
     */
    private const int VERTEX_NAME = 3;

    /**
     * The vertex cached.
     */
    private const int VERTEX_CACHED = 4;

    /**
     * The vertex started.
     */
    private const int VERTEX_STARTED = 5;

    /**
     * The vertex completed.
     */
    private const int VERTEX_COMPLETED = 6;

    /**
     * The vertex error.
     */
    private const int VERTEX_ERROR = 7;

    /**
     * The log message.
     */
    private const int LOG_MESSAGE = 4;

    /**
     * @param  list<string>  $texts  the steps that started and what they printed, in order
     * @param  list<string>  $errors  the errors of the steps that failed
     */
    private function __construct(public array $texts, public array $errors) {}

    /**
     * The trace of one base64 message.
     *
     * @param  string  $encoded
     * @return self
     *
     * @throws ImageBuildFailed when the message is not a status of the builder
     */
    public static function of(string $encoded): self
    {
        $bytes = base64_decode($encoded, true);

        if ($bytes === false) {
            throw ImageBuildFailed::unreadableTrace();
        }

        $trace = new self([], []);

        foreach (ProtobufReader::fieldsOf($bytes) as $field) {
            $trace = $trace->with(self::statusEntryOf($field));
        }

        return $trace;
    }

    /**
     * This trace followed by the other.
     */
    private function with(self $other): self
    {
        return new self([...$this->texts, ...$other->texts], [...$this->errors, ...$other->errors]);
    }

    /**
     * What one field of the status says: a step, what a step printed, or nothing.
     */
    private static function statusEntryOf(ProtobufField $field): self
    {
        return match (true) {
            $field->is(self::VERTEXES) => self::vertexOf($field->text()),
            $field->is(self::LOGS) => self::logOf($field->text()),
            default => new self([], []),
        };
    }

    /**
     * The name of a step that starts or is answered from the cache, and its error.
     */
    private static function vertexOf(string $bytes): self
    {
        $name = None::create();
        $error = None::create();
        $isCached = false;
        $isStarted = false;
        $isCompleted = false;

        foreach (ProtobufReader::fieldsOf($bytes) as $field) {
            $text = Option::fromValue($field->text());
            $name = $field->is(self::VERTEX_NAME) ? $text : $name;
            $error = $field->is(self::VERTEX_ERROR) ? $text : $error;
            $isCached = $field->is(self::VERTEX_CACHED) ? $field->isTrue() : $isCached;
            $isStarted = $isStarted || $field->is(self::VERTEX_STARTED);
            $isCompleted = $isCompleted || $field->is(self::VERTEX_COMPLETED);
        }

        $isAtTurningPoint = $isCached ? $isCompleted : $isStarted && ! $isCompleted;
        $line = $name->filter(static fn (): bool => $isAtTurningPoint)->map(
            static fn (string $step): string => "{$step}\n",
        );

        return new self(iterator_to_array($line, false), iterator_to_array($error, false));
    }

    /**
     * What a step printed in one log message.
     */
    private static function logOf(string $bytes): self
    {
        $texts = [];

        foreach (ProtobufReader::fieldsOf($bytes) as $field) {
            if ($field->is(self::LOG_MESSAGE)) {
                $texts[] = $field->text();
            }
        }

        return new self($texts, []);
    }
}
