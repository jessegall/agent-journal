<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Deprecated\Drivers\Exceptions\DriverReplyMalformed;
use App\Deprecated\Drivers\Hooks\Dtos\DriverReplyBody;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Support\Storage\Data\RecordedReply;
use JsonException;
use JsonSerializable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * What the journal hands back to a driver's hook: its standard output, standard error and exit code.
 *
 * @deprecated
 */
final readonly class DriverReply implements JsonSerializable
{
    private const string NO_OUTPUT = '';

    private const int BLOCKING_EXIT = 2;

    public function __construct(
        public string $stdout,
        public string $stderr,
        public int $exitCode,
    ) {}

    public static function fromRecorded(RecordedReply $reply): self
    {
        return new self($reply->stdout, $reply->stderr, $reply->exitCode);
    }

    /**
     * The reply the journal sent for a hook call.
     *
     * @throws JsonException when the body is not JSON
     * @throws DriverReplyMalformed when it is not a reply of standard output, standard error and exit code
     */
    public static function fromJournal(string $body): self
    {
        try {
            return DriverReplyBody::from(json_decode($body, true, 4, JSON_THROW_ON_ERROR))->reply();
        } catch (CannotCreateData|TypeError $malformed) {
            throw DriverReplyMalformed::because($malformed);
        }
    }

    /**
     * A refusal the driver reads on standard error, with the exit code that blocks the call and nothing on output.
     */
    public static function refusedOnStandardError(string $refusal): self
    {
        return new self(stdout: self::NO_OUTPUT, stderr: $refusal."\n", exitCode: self::BLOCKING_EXIT);
    }

    public static function emptyObject(): self
    {
        return new self('{}', self::NO_OUTPUT, 0);
    }

    public static function withOutput(string $output): self
    {
        return new self($output, self::NO_OUTPUT, 0);
    }

    public static function json(Data $body): self
    {
        $stdout = json_encode(
            (object) $body->toArray(),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        return new self($stdout, self::NO_OUTPUT, 0);
    }

    /**
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'stdout' => $this->stdout,
            'stderr' => $this->stderr,
            'exitCode' => $this->exitCode,
        ];
    }

    public function recordedAs(ReplyType $type): RecordedReply
    {
        return RecordedReply::of($type, $this->stdout, $this->stderr, $this->exitCode);
    }
}
