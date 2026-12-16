<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\PageComponentData;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Data\SessionMarkData;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * Opens the mark of a session start: the exact reply and the instruction file the agent was given, for a viewer who is
 * a member of every chat a line of it came from; the summary alone for anyone else and for a start whose sources are
 * private or unknown.
 */
final readonly class SessionDialog implements MarkDialog
{
    private const string COMPONENT = 'exports/SessionMark';

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function version(): int
    {
        return 1;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ChatMark $mark, Actor $viewer, array $payload): MarkDialogData
    {
        $start = self::startIn($payload);
        $isReadable = $start->isDefined() && $this->canRead($mark, $viewer, $payload);

        if (! $isReadable) {
            return MarkDialogData::unavailable($mark);
        }

        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        return MarkDialogData::content($mark, $component, $start->get(), None::create());
    }

    /**
     * The start the payload holds; none for a payload of another shape.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<SessionMarkData>
     */
    private static function startIn(array $payload): Option
    {
        $hook = $payload['hook'] ?? null;
        $file = $payload['file'] ?? null;
        $subjects = $payload['subjects'] ?? null;

        $isStart = is_string($hook)
            && ($file === null || is_string($file))
            && is_bool($payload['actorOnly'] ?? null)
            && is_bool($payload['unavailable'] ?? null)
            && self::isTextList($subjects);

        if (! $isStart) {
            return None::create();
        }

        $start = new SessionMarkData($hook, Option::fromValue($file));

        return Option::fromValue($start);
    }

    /**
     * Whether the viewer may read the start: nobody when a source was unknown, the agent alone for a private one, and
     * otherwise a member of every chat a line came from.
     *
     * @param  ChatMark  $mark
     * @param  Actor  $viewer
     * @param  array<string, mixed>  $payload
     * @return bool
     */
    private function canRead(ChatMark $mark, Actor $viewer, array $payload): bool
    {
        $isClosed = $payload['unavailable'] || ($payload['actorOnly'] && $viewer->getKey() !== $mark->actor_id);

        if ($isClosed) {
            return false;
        }

        foreach ($payload['subjects'] as $subject) {
            $isMember = InboxSubject::inboxIdOf($subject)->flatMap(
                fn (string $inboxId): Option => $this->inboxes->memberInboxOf($viewer, $inboxId),
            )->isDefined();

            if (! $isMember) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the value is a list of texts.
     */
    private static function isTextList(mixed $values): bool
    {
        $isList = is_array($values) && array_is_list($values);

        if (! $isList) {
            return false;
        }

        foreach ($values as $value) {
            if (! is_string($value)) {
                return false;
            }
        }

        return true;
    }
}
