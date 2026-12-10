<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Pages;

use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\RecordReaderData;
use Domain\Inboxes\Http\Layouts\InboxesPageLayout;
use Domain\Inboxes\Models\Message;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One inbox beside the list: the inbox and its messages, newest first. Opening it changes nothing.
 */
final class InboxShowPage extends InboxesPageLayout
{
    private const string MESSAGES_TITLE = 'Messages';

    private const string MEMBERS_TITLE = 'Members';

    protected function selectedKey(Request $request): string|null
    {
        return $this->inboxId($request);
    }

    protected function reader(Request $request): Option
    {
        $inbox = $this->inboxes->findOrFail($this->inboxId($request));
        $messages = $this->inboxes->messagesOf($inbox)->map(self::messageLineOf(...))->all();
        $members = array_map(self::memberLineOf(...), $this->inboxes->memberIdsOf($inbox->id));
        $reader = RecordReaderData::from([
            'title' => $inbox->label,
            'subtitle' => Optional::create(),
            'fields' => [],
            'body' => Optional::create(),
            'sections' => [
                ReaderSectionData::from(['title' => self::MESSAGES_TITLE, 'lines' => $messages]),
                ReaderSectionData::from(['title' => self::MEMBERS_TITLE, 'lines' => $members]),
            ],
        ]);

        return Some::create($reader);
    }

    /**
     * One message as a line: its text, noted with its number.
     */
    private static function messageLineOf(Message $message): ReaderLineData
    {
        return ReaderLineData::from(['text' => $message->body, 'note' => "Message {$message->number}"]);
    }

    /**
     * One member as a line.
     */
    private static function memberLineOf(string $memberId): ReaderLineData
    {
        return ReaderLineData::from(['text' => $memberId, 'note' => Optional::create()]);
    }

    /**
     * The id of the inbox in the address.
     */
    private function inboxId(Request $request): string
    {
        return (string) $request->route('inbox');
    }
}
