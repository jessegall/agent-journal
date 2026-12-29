<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Shell\Exceptions\HookProgramAway;
use App\Engine\Shell\Lines\Data\ReadQuestionData;
use App\Engine\Shell\Lines\Data\WrapQuestionData;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Dto\WrappedLine;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Throwable;
use Illuminate\Container\Attributes\Scoped;

/**
 * The program in Rust that answers the hooks around a tool, and reads and wraps shell commands for the rest of the
 * journal.
 */
#[Scoped]
final readonly class HookProgram
{
    /**
     * The most seconds a question may take.
     */
    private const int SECONDS_LIMIT = 5;

    /**
     * How long is waited before each next try while the program cannot be reached, as when it starts again; in milliseconds.
     */
    private const array WAITS = [100, 300, 1000];

    public function __construct(
        private Factory $http,
        #[Config('journal.hooks.address')]
        private string $address,
    ) {}

    /**
     * How the program reads the command; it fails when the program cannot be reached.
     */
    public function read(ReadQuestionData $question): ShellLine
    {
        // An empty list of shapes has to arrive as an object too.
        $body = [
            ...$question->toArray(),
            'learned' => (object) $question->learned,
        ];

        return ShellLine::from($this->replyTo('/read', $body));
    }

    /**
     * The command as it runs inside the shell executor; it fails when the program cannot be reached.
     */
    public function wrap(WrapQuestionData $question): WrappedLine
    {
        return WrappedLine::from($this->replyTo('/wrap', $question->toArray()));
    }

    /**
     * The reply of the program to the values sent to the path.
     *
     * @param  string  $path
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function replyTo(string $path, array $body): array
    {
        try {
            return $this->http->baseUrl($this->address)
                ->timeout(self::SECONDS_LIMIT)
                ->retry(self::WAITS, when: self::isAway(...))
                ->post($path, $body)
                ->throw()
                ->json();
        } catch (ConnectionException $failure) {
            throw new HookProgramAway($this->address, $failure);
        }
    }

    /**
     * Whether the question failed because the program cannot be reached.
     */
    private static function isAway(Throwable $failure): bool
    {
        return $failure instanceof ConnectionException;
    }
}
