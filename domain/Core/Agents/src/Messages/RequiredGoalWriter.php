<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Dto\RequiredDuty;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Dto\RequiredSubject;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Writes what an agent reads about a required goal.
 */
#[Scoped]
final readonly class RequiredGoalWriter
{
    /**
     * The most characters of a name that a line takes.
     */
    private const int NAME_LIMIT = 80;

    public function __construct(
        private InboxesApi $inboxes,
        private ActorNameReader $names,
        private MessageTextWriter $texts,
        private ActorResolver $actors,
    ) {}

    /**
     * Who wrote the message of the duty, and where; none once it is gone.
     *
     * @param  RequiredGoalItem  $item
     * @return Option<RequiredSubject>
     */
    public function subjectOf(RequiredGoalItem $item): Option
    {
        foreach ($this->inboxes->findMessageById($item->messageId) as $message) {
            foreach ($this->inboxes->findById($item->inboxId) as $inbox) {
                return new Some(new RequiredSubject(
                    item: $item,
                    writerId: $message->actorId,
                    writer: self::plain($this->names->nameOf($message->actorId)),
                    chat: self::plain($inbox->label),
                ));
            }
        }

        return new None();
    }

    /**
     * Who wrote the message of each of the duties and where, in their order, read for all of them at once; a duty whose
     * message or chat is gone is left out.
     *
     * @param  list<RequiredGoalItem>  $items
     * @return list<RequiredSubject>
     */
    public function subjectsOf(array $items): array
    {
        $messageIds = array_map(static fn (RequiredGoalItem $item): string => $item->messageId, $items);
        $inboxIds = array_map(static fn (RequiredGoalItem $item): string => $item->inboxId, $items);

        $messages = $this->inboxes->findMessages(MessageFilters::all()->only($messageIds), new MessageHeaders());
        $inboxes = $this->inboxes->findMany(InboxFilters::all()->only(array_values(array_unique($inboxIds))));
        $names = $this->names->namesOf($messages->pluck('actorId')->values()->all());
        $subjects = [];

        foreach ($items as $item) {
            $message = $messages->get($item->messageId);
            $inbox = $inboxes->get($item->inboxId);

            if ($message === null || $inbox === null) {
                continue;
            }

            $subjects[] = new RequiredSubject(
                item: $item,
                writerId: $message->actorId,
                writer: self::plain($names[$message->actorId] ?? $message->actorId),
                chat: self::plain($inbox->label),
            );
        }

        return $subjects;
    }

    /**
     * What is to be done for each of the duties, as subjectsOf reads them.
     *
     * @param  list<RequiredGoalItem>  $items
     * @return list<RequiredDuty>
     */
    public function whatOfEach(array $items): array
    {
        return array_map(
            fn (RequiredSubject $subject): RequiredDuty => new RequiredDuty($subject->item, $this->whatOf($subject)),
            $this->subjectsOf($items),
        );
    }

    /**
     * The direction that names a duty as the one to go on with, with its message when the agent has to be given it.
     *
     * @param  RequiredSubject  $subject
     * @param  int  $usesLeft
     * @param  Option<string>  $readerId  the agent to give the message to, as a delivery writes it
     * @return string
     */
    public function direction(RequiredSubject $subject, int $usesLeft, Option $readerId = new None()): string
    {
        $key = $subject->item->isCounted ? 'agents.prompts.goal_now' : 'agents.prompts.goal_now_uncounted';
        $line = "{$this->line($key, $subject, $usesLeft)} {$this->howPrompt($subject)}";

        foreach ($readerId as $actorId) {
            $batch = $this->texts->textsOf(
                $subject->item->inboxId,
                [$subject->item->messageId],
                $this->actors->actorOf($actorId),
                new Some(new MessageRoom()),
            );

            return "{$line}\n\n{$batch->text}";
        }

        return $line;
    }

    /**
     * The direction back to a duty the agent was directed to before.
     */
    public function again(RequiredSubject $subject, int $usesLeft): string
    {
        $key = $subject->item->isCounted ? 'agents.prompts.goal_again' : 'agents.prompts.goal_again_uncounted';

        return $this->line($key, $subject, $usesLeft);
    }

    /**
     * Why the agent may not stop.
     */
    public function beforeStop(RequiredSubject $subject): string
    {
        return "{$this->line('agents.prompts.goal_before_stop', $subject)} {$this->howPrompt($subject)}";
    }

    /**
     * Why a tool is refused once the uses for a duty are spent.
     */
    public function first(RequiredSubject $subject): string
    {
        return "{$this->line('agents.prompts.goal_first', $subject)} {$this->howPrompt($subject)}";
    }

    /**
     * How many tools the agent has left for the duty.
     */
    public function usesLeft(RequiredSubject $subject, int $usesLeft): string
    {
        $line = trans_choice('agents.prompts.goal_uses_left', $usesLeft, ['what' => $this->whatOf($subject)]);

        return Str::ucfirst($line);
    }

    /**
     * A name as one short line without quotation marks, so whoever chose it writes neither a line of their own nor
     * words outside the marks around it into what the journal says.
     */
    private static function plain(string $name): string
    {
        $line = Str::squish(Str::remove(['"', '“', '”', '„', '«', '»'], $name));

        return Str::substr($line, 0, self::NAME_LIMIT);
    }

    /**
     * The line of a language key about the duty.
     */
    private function line(string $key, RequiredSubject $subject, int $usesLeft = 0): string
    {
        $line = __($key, [
            'what' => $this->whatOf($subject),
            'inbox' => $subject->item->inboxId,
            'message' => $subject->item->messageId,
            'left' => $usesLeft,
        ]);

        return Str::ucfirst($line);
    }

    /**
     * How the duty is done, with the tool that does it.
     */
    private function howPrompt(RequiredSubject $subject): string
    {
        $values = ['message' => $subject->item->messageId];

        foreach ($subject->item->howToRead as $reading) {
            if ($subject->item->action->is(RequiredAction::ReadAndAnswer)) {
                return "{$reading} ".__('agents.prompts.how_answer', $values);
            }

            return $reading;
        }

        return __("agents.prompts.how_{$subject->item->action->value}", $values);
    }

    /**
     * What is to be done with the message, such as answer Ada in Sales.
     */
    private function whatOf(RequiredSubject $subject): string
    {
        $what = __("agents.prompts.required_{$subject->item->action->value}", [
            'writer' => $subject->writer,
            'chat' => $subject->chat,
        ]);

        foreach ($subject->item->on as $record) {
            return self::recordPrompt($what, $record);
        }

        return $what;
    }

    /**
     * The duty with the record its message is about.
     */
    private static function recordPrompt(string $what, string $record): string
    {
        return __('agents.prompts.required_on', [
            'what' => $what,
            'record' => $record,
        ]);
    }
}
