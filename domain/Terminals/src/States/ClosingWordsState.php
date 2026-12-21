<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Models\TerminalChat;
use Generator;

/**
 * Writes what the agent wrote in a turn in its terminal chat as one message, once a turn; the next prompt starts a turn
 * that may close with the same words.
 */
#[State(AgentActorType::class, 'terminals.closing_words', uniqueBy: new Some([]))]
final class ClosingWordsState extends ActorState
{
    /**
     * The closing words written in this turn, so a stop repeated in one turn writes them once.
     *
     * @var Option<string>
     */
    public Option $writtenWords;

    public function __construct(private readonly CurrentRun $run, private readonly RunTextLog $texts) {}

    // ----------[ Hooks ]----------

    /**
     * Starts a new turn, which may close with the same words.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->writtenWords = new None();

        return [];
    }

    /**
     * Writes the texts of the agent's turn, the closing words last, in the chat as the agent's message, once: the reply
     * of its turn when the agent may stop.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $words = trim((string) $call->closingWords());

        $isEmpty = Option::fromValue($words)->isEmpty();
        $isRepeated = $this->writtenWords->select($words)->isDefined();
        $isNothingNew = $isEmpty || $isRepeated;

        if ($isNothingNew) {
            return;
        }

        foreach (TerminalChat::query()->forAgent($this->actorId)->option() as $chat) {
            $this->writtenWords = new Some($words);

            $body = $this->bodyOf($words);

            if ($body === '') {
                $this->closeTurn();

                return;
            }

            yield new OnDelivery(
                fn (): array => [$this->batchOf($chat->inbox_id, $body, isTurnReply: true)],
                otherwise: new Some(fn (): array => [$this->batchOf($chat->inbox_id, $body, isTurnReply: false)]),
            );
        }
    }

    // ----------[ Internals ]----------

    /**
     * Every text of the turn in its order, the closing words last; the closing words alone when a message cannot hold
     * them all. What stands in a message already, as someone else wrote in the chat meanwhile, is left out.
     */
    private function bodyOf(string $closingWords): string
    {
        $texts = $this->run->origin()->map($this->texts->textsOf(...))->getOrElse([]);

        $closing = $this->run->origin()
            ->map(fn (RunOrigin $origin): string => $this->texts->unwrittenPartOf($origin, $closingWords))
            ->getOrElse($closingWords);

        $isLastTextCut = $texts !== [] && str_starts_with($closing, array_last($texts));

        if ($isLastTextCut) {
            array_pop($texts);
        }

        $body = implode("\n\n", array_filter([...$texts, $closing]));

        if (mb_strlen($body) > CreateMessageData::BODY_LENGTH_LIMIT) {
            return $closing;
        }

        return $body;
    }

    /**
     * The write of the words in the inbox, in the transaction of the hook: the words count as written only when it succeeds.
     */
    private function batchOf(string $inboxId, string $words, bool $isTurnReply): AtomicCommandBatch
    {
        return new AtomicCommandBatch($this->writeOf($inboxId, $words, $isTurnReply));
    }

    /**
     * The command that writes the words in the inbox as the agent.
     *
     * @param  string  $inboxId
     * @param  string  $words
     * @param  bool  $isTurnReply
     * @return Generator<int, CreateTerminalMessageCommand>
     */
    private function writeOf(string $inboxId, string $words, bool $isTurnReply): Generator
    {
        $data = CreateMessageData::new($words);

        yield new CreateTerminalMessageCommand($this->actorId, $inboxId, $data, [], $isTurnReply);

        $this->closeTurn();
    }

    /**
     * Lets go of the turn's texts, which stand in a message now.
     */
    private function closeTurn(): void
    {
        $closingWords = $this->writtenWords->getOrElse('');

        foreach ($this->run->origin() as $origin) {
            $this->texts->close($origin, $closingWords);
        }
    }
}
