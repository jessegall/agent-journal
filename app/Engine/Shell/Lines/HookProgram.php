<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Shell\Lines\Data\ReadQuestionData;
use App\Engine\Shell\Lines\Data\WrapQuestionData;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Dto\WrappedLine;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;

/**
 * The program in Rust that answers the hooks around a tool, and reads and wraps shell commands for the rest of the
 * journal.
 */
final readonly class HookProgram
{
    /**
     * The most seconds a question may take.
     */
    private const int SECONDS_LIMIT = 5;

    public function __construct(
        private Factory $http,
        #[Config('journal.hooks.address')]
        private string $address,
    ) {}

    /**
     * How the program reads the command; it fails when the program gives no answer.
     */
    public function read(ReadQuestionData $question): ShellLine
    {
        // An empty list of shapes has to arrive as an object too.
        $body = [
            ...$question->toArray(),
            'learned' => (object) $question->learned,
        ];

        return ShellLine::from([
            ...$this->replyTo('/read', $body),
            'source' => $question->command,
        ]);
    }

    /**
     * The command as it runs inside the shell executor; it fails when the program gives no answer.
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
        return $this->http->baseUrl($this->address)
            ->timeout(self::SECONDS_LIMIT)
            ->post($path, $body)
            ->throw()
            ->json();
    }
}
