<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\Dto\ChatPrompt;
use Domain\Core\Agents\Messages;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Messages\TurnQuestionReader::class)]
final class TurnQuestionReaderTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_what_a_child_wrote_on_the_way_asks_for_no_answer(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $messageId = $this->asActor($child, fn (): string => $this->write($inboxId, 'Half way.'));

        $this->assertTrue($this->questionOf($parent->actorId(), $inboxId, $messageId)->isEmpty());
    }

    public function test_a_child_that_asks_for_an_answer_gets_the_turn_words(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $data = CreateMessageData::new('Which routes?')->withAnswerRequested(true);
        $command = new CreateMessageCommand($inboxId, $data);
        $messageId = $this->asActor($child, fn (): string => $this->dispatch($command)->id);

        $this->assertTrue($this->questionOf($parent->actorId(), $inboxId, $messageId)->isDefined());
    }

    /**
     * The question a prompt of the message starts the actor's turn for, the actor's chat being another inbox.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @return Option<MessageContract>
     */
    private function questionOf(string $actorId, string $inboxId, string $messageId): Option
    {
        $prompt = "[inbox={$inboxId}, message={$messageId}, from=Child]\nHalf way.";

        return $this->app->make(TurnQuestionReader::class)
            ->questionStartedBy(new ChatPrompt($prompt, $actorId, '01jaaaaaaaaaaaaaaaaaaaaaa9'));
    }
}
