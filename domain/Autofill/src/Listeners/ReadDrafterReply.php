<?php

declare(strict_types=1);

namespace Domain\Autofill\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Autofill\Commands\UpdateDraft\UpdateDraftCommand;
use Domain\Autofill\Data\DraftValueData;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Dtos\DrafterReply;
use Domain\Autofill\Models\Draft;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesStore;

/**
 * Reads the drafter's reply in its chat into the draft waiting there: the values of the dialog's own fields, or a
 * refusal when the reply holds none.
 */
final readonly class ReadDrafterReply
{
    private const string NO_VALUES = 'The agent did not fill the fields. Try another sentence.';

    public function __construct(private CommandBus $commands, private InboxesStore $inboxes) {}

    /**
     * Fills the waiting draft from the drafter's message; the actor's own messages are left alone.
     */
    public function handle(MessageCreated $event): void
    {
        $waiting = Draft::query()->waitingInChat($event->inboxId)->newestFirst()->option();
        $draft = $waiting->filter(static fn (Draft $found): bool => $found->actor_id !== $event->writerId);

        foreach ($draft as $replied) {
            $message = $this->inboxes->messageOf($event->inboxId, $event->messageId);
            $data = self::updateOf($replied, $message->body);
            $this->commands->dispatch(new UpdateDraftCommand($replied->id, $data));
        }
    }

    /**
     * The update the reply gives: the values of the draft's fields it names, or the refusal when it names none.
     */
    private static function updateOf(Draft $draft, string $body): UpdateDraftData
    {
        $values = self::valuesIn(self::jsonIn($body), $draft->fieldNames());

        if ($values === []) {
            return UpdateDraftData::refused(self::NO_VALUES);
        }

        return UpdateDraftData::filled($values);
    }

    /**
     * The JSON object in the reply, from its first opening brace to its last closing one; empty when it has none.
     */
    private static function jsonIn(string $body): string
    {
        $start = strpos($body, '{');
        $end = strrpos($body, '}');
        $isBraced = $start !== false && $end !== false;

        if (! $isBraced) {
            return '';
        }

        $json = substr($body, $start, $end - $start + 1);

        if (! json_validate($json)) {
            return '';
        }

        return $json;
    }

    /**
     * The text values the JSON gives the named fields.
     *
     * @param  list<string>  $names
     * @return list<DraftValueData>
     */
    private static function valuesIn(string $json, array $names): array
    {
        if ($json === '') {
            return [];
        }

        $reply = DrafterReply::from(json_decode($json, true));
        $values = [];

        foreach ($names as $name) {
            $value = $reply->values[$name] ?? null;

            if (self::isText($value)) {
                $values[] = DraftValueData::from(['name' => $name, 'value' => $value]);
            }
        }

        return $values;
    }

    /**
     * Whether the value is text with something in it.
     */
    private static function isText(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
