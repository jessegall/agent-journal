<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Illuminate\Testing\TestResponse;

/**
 * Gives the signs a running terminal gives, with how it takes the newer files of the journal.
 */
trait SignsTerminals
{
    /**
     * A sign of the terminal of the token, which works with the newest files unless the headers say otherwise.
     *
     * @param  string  $token
     * @param  array<string, string>  $headers
     * @return TestResponse
     */
    private function signWith(string $token, array $headers = []): TestResponse
    {
        $newest = [TerminalSignRequest::DIGEST_HEADER => $this->app->make(TerminalBundle::class)->digest()];

        return $this->withToken($token)
            ->post(route('terminals.sign'), headers: [...$newest, ...$headers])
            ->assertNoContent();
    }

    /**
     * The headers of a terminal that works with older files, whose user gave the answer.
     *
     * @param  string  $answer
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    private static function olderFiles(string $answer, array $headers = []): array
    {
        return [
            TerminalSignRequest::DIGEST_HEADER => 'older',
            TerminalSignRequest::ANSWER_HEADER => $answer,
            ...$headers,
        ];
    }

    /**
     * The headers of an older terminal that has the newest files and still says that it needs a new start.
     *
     * @return array<string, string>
     */
    private static function ofAnOlderTerminalThatWaitsForRestart(): array
    {
        return [TerminalSignRequest::ANSWER_HEADER => 'always', 'Journal-Needs-Restart' => 'yes'];
    }
}
