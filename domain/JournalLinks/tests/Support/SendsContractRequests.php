<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\Support\EngineTestCase;

/**
 * Sends this journal the requests of the contract another one sends, signed in nowhere.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SendsContractRequests
{
    /**
     * A question of the contract, by the name of its file, with other values where given.
     *
     * @param  string  $name
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function question(string $name, array $values = []): array
    {
        return [...File::json(dirname(__DIR__)."/Fixtures/contract/v1/{$name}.json"), ...$values];
    }

    /**
     * The answer to a journal that joins.
     *
     * @param  array<string, mixed>  $question
     * @return TestResponse
     */
    private function accept(array $question): TestResponse
    {
        $this->leave();

        return $this->postJson('/journal-invites/accept', $question);
    }

    /**
     * The answer to a journal that exchanges over the link with the key.
     *
     * @param  JournalLink  $link
     * @param  string  $key
     * @param  array<string, mixed>  $question
     * @return TestResponse
     */
    private function exchange(JournalLink $link, string $key, array $question): TestResponse
    {
        $this->leave();

        return $this->withToken($key)->postJson("/journal-links/{$link->id}/exchange", $question);
    }

    /**
     * Signs everyone out, as another journal is no user here.
     */
    private function leave(): void
    {
        $this->app->make('auth')->guard()->logout();

        $this->withExceptionHandling();
    }
}
