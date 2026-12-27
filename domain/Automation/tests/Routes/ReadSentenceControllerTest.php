<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Http\Controllers\ReadSentenceController;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadSentenceController::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ReadSentenceControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_it_says_whether_a_sentence_asks_for_an_automation(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->postJson('/automation-sentences', $this->typedIn($chatId, 'Every friday at 16:00, tell me more'))
            ->assertExactJson(['asksForAutomation' => true]);

        $this->postJson('/automation-sentences', $this->typedIn($chatId, 'Every friday we rest'))
            ->assertExactJson(['asksForAutomation' => false]);
    }

    public function test_a_chat_somebody_may_not_write_in_reads_nothing(): void
    {
        $this->actor();

        $chatId = $this->openInbox('Elsewhere', [$this->newActor()])->id;

        $this->withExceptionHandling();

        $this->postJson('/automation-sentences', $this->typedIn($chatId, 'When Ada says done, tell me more'))
            ->assertForbidden();
    }

    /**
     * What the browser sends of the words typed in the chat.
     *
     * @param  string  $chatId
     * @param  string  $sentence
     * @return array<string, string>
     */
    private function typedIn(string $chatId, string $sentence): array
    {
        return ['place' => "inbox:{$chatId}", 'sentence' => $sentence, 'timezone' => 'Europe/Amsterdam'];
    }
}
