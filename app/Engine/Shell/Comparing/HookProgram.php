<?php

declare(strict_types=1);

namespace App\Engine\Shell\Comparing;

use App\Engine\Shell\Comparing\Data\LineReadingData;
use App\Engine\Shell\Comparing\Data\ReadingQuestionData;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;

/**
 * The program in rust/hooks, which answers the hooks around the tools of agents and reads a command on request.
 */
final readonly class HookProgram
{
    /**
     * The most seconds a question may take.
     */
    private const int SECONDS_LIMIT = 5;

    /**
     * The address of the question how a command is read.
     */
    private const string READ = '/read';

    public function __construct(
        private Factory $http,
        #[Config('journal.hooks.address')]
        private string $address,
    ) {}

    /**
     * How the program reads the command; it fails when the program gives no answer.
     */
    public function readingOf(ReadingQuestionData $question): LineReadingData
    {
        // An empty list of shapes has to arrive as an object too.
        $body = [
            ...$question->toArray(),
            'learned' => (object) $question->learned,
        ];

        return LineReadingData::from($this->post(self::READ, $body)->json());
    }

    /**
     * The answer of the program to the values sent to the path.
     *
     * @param  string  $path
     * @param  array<string, mixed>  $body
     * @return Response
     */
    private function post(string $path, array $body): Response
    {
        return $this->http->baseUrl($this->address)->timeout(self::SECONDS_LIMIT)->post($path, $body)->throw();
    }
}
