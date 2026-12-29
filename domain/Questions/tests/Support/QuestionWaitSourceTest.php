<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Questions\Support\QuestionWaitSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(QuestionWaitSource::class)]
final class QuestionWaitSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsChatQuestions;

    public function test_the_inboxes_of_one_asker_and_of_three_are_read_with_one_query(): void
    {
        $source = $this->app->make(QuestionWaitSource::class);
        $asked = [];
        $silent = $this->newActor();

        foreach (range(1, 3) as $number) {
            $asker = $this->newActor();
            $inboxId = $this->askingIn($asker);
            $asked[$asker->actorId()] = [$inboxId];
            $actorIds = [...array_keys($asked), $silent->actorId()];
            $found = [];

            $queries = $this->queriesOn('questions', function () use (&$found, $source, $actorIds): void {
                $found = $source->askedInboxIds($actorIds);
            });

            $this->assertCount(1, $queries);
            $this->assertEquals($asked, $found);
        }
    }

    /**
     * Has the actor ask a question in a chat of its own, and gives back the chat's id.
     */
    private function askingIn(Actor $asker): string
    {
        return $this->asActor($asker, function () use ($asker): string {
            $chatId = $this->chatOf($asker)->id;

            $this->question();

            return $chatId;
        });
    }
}
