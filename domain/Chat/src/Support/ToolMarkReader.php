<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Http\Dialogs\Enums\DialogHeight;
use Domain\Chat\Attributes\OpensAtHeight;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\WriteChatMark\WriteChatMarkCommand;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Dto\MarkBinding;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkPreview;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Dto\MarkWrite;
use Domain\Chat\Dto\SealedContent;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Container\Container;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the action behind a mark says of it: the command that writes the mark, with its private content sealed, and how
 * the mark reads and opens for a viewer.
 */
#[Scoped]
final readonly class ToolMarkReader
{
    /**
     * The keys of the chat's own actions.
     */
    public const string START = 'start';

    public const string COMPACT = 'compact';

    public const string COMPACTING = 'compacting';

    /**
     * The line of a compaction that went on below it, or never came to its end.
     */
    public const string COMPACTION_LEFT = 'compaction_left';

    /**
     * The marks that stand across the conversation.
     */
    public const array BOUNDARIES = [self::COMPACT, self::COMPACTING, self::COMPACTION_LEFT];

    public const string DONE = 'done';

    public const string STOPPED = 'stopped';

    public const string RESTARTED = 'restarted';

    public const string PANIC = 'chat.panic';

    public const string PROCESS = 'chat.process';

    public function __construct(
        private ToolMarkRegistry $toolMarks,
        private MarkPreviewFilter $previews,
        private MarkSeal $seal,
        private MarkSummary $summary,
        private Container $container,
    ) {}

    /**
     * The command that writes the mark of the action with the key in the chat the source's run works in; none for a run
     * of anything but a chat. A source that does not match the action is refused.
     *
     * @param  MarkSource  $source
     * @param  string  $key
     * @param  MarkContent  $content
     * @return Option<WriteChatMarkCommand>
     */
    public function commandOf(MarkSource $source, string $key, MarkContent $content): Option
    {
        $toolMark = $this->toolMarks->markWithKey($key)
            ->filter(self::isSourceOf(?, $source))
            ->getOrThrow(ChatMarkRefused::unknownSource());

        foreach (InboxSubject::inboxIdOf($source->origin->subject) as $inboxId) {
            $write = $this->writeOf($toolMark, $source, $inboxId, $content);

            return new Some(new WriteChatMarkCommand($source->origin->actorId, $write, new Some($inboxId)));
        }

        return None::create();
    }

    /**
     * What the mark opens: its public facts, and the content of its action's dialog when the action is
     * installed in the same version and the content opens; the summary alone when it does not. A mark from before marks
     * kept their source opens with its public facts.
     *
     * @param  ChatMarkResource  $mark
     * @param  Option<SealedContent>  $sealed  the content the mark keeps sealed; none when it keeps none
     * @return MarkDialogData
     */
    public function read(ChatMarkResource $mark, Option $sealed = new None()): MarkDialogData
    {
        $public = $this->summary->publicDetails($mark);
        $dialog = $sealed->map($this->dialogOf($mark, ?));

        return $dialog->getOrCall(static fn (): MarkDialogData => MarkDialogData::facts($mark, []))
            ->withPublicFacts($public);
    }

    /**
     * Whether the mark is the chat's own line of a compaction, which stands across the whole conversation.
     */
    public function isBoundary(ChatMarkResource $mark): bool
    {
        return $mark->owner->select(ChatDomain::class)->isDefined()
            && $mark->markKey->filter(static fn (string $key): bool => in_array($key, self::BOUNDARIES, true))->isDefined();
    }

    /**
     * Whether the mark is the line of a compaction that goes on.
     */
    public function isRunning(ChatMarkResource $mark): bool
    {
        return $this->isBoundary($mark) && $mark->markKey->select(self::COMPACTING)->isDefined();
    }

    /**
     * The words for several lines like the mark right after each other; none for a step, or a line that stands alone.
     *
     * @param  ChatMarkResource  $mark
     * @return Option<string>
     */
    public function groupLineOf(ChatMarkResource $mark): Option
    {
        return $mark->markKey
            ->flatMap($this->toolMarks->markWithKey(...))
            ->flatMap(static fn (ToolMark $toolMark): Option => $toolMark->groupLine());
    }

    /**
     * Whether the record of the mark opens beside the chat as it comes in; never for a mark no running domain gives.
     */
    public function opensPanel(ChatMarkResource $mark): bool
    {
        return $mark->markKey
            ->flatMap($this->toolMarks->markWithKey(...))
            ->filter(static fn (ToolMark $toolMark): bool => $toolMark->opensPanel())
            ->isDefined();
    }

    /**
     * How high the dialog of the mark opens, which its page needs before the dialog is read.
     */
    public function dialogHeightOf(ChatMarkResource $mark): DialogHeight
    {
        if ($mark->toolCallId->isDefined()) {
            return DialogHeight::Middle;
        }

        return $mark->markKey
            ->flatMap($this->toolMarks->markWithKey(...))
            ->flatMap(static fn (ToolMark $toolMark): Option => $toolMark->dialog())
            ->flatMap(static fn (string $dialog): Option => Reflector::of($dialog)->findAttribute(OpensAtHeight::class))
            ->map(static fn (OpensAtHeight $opened): DialogHeight => $opened->height)
            ->getOrElse(DialogHeight::Short);
    }

    /**
     * Whether the source is one the action names: its producer, its moment, and one of its tools or, for an action of
     * no tool, its own key.
     */
    private static function isSourceOf(ToolMark $toolMark, MarkSource $source): bool
    {
        $isAction = in_array($source->action, $toolMark->tools(), true)
            || ($toolMark->tools() === [] && $source->action === $toolMark->key());

        return $toolMark->writer()->select($source->writer)->isDefined()
            && $toolMark->step()->is($source->step)
            && $isAction;
    }

    /**
     * The checked mark of the action for the source in the chat, with its content sealed to it.
     */
    private function writeOf(
        ToolMark $toolMark,
        MarkSource $source,
        string $inboxId,
        MarkContent $content,
    ): MarkWrite {
        $key = $toolMark->key();
        $owner = $this->toolMarks->ownerOfKey($key)->get();
        $occurrence = self::occurrenceOf($toolMark, $source);
        $origin = $source->origin;

        $binding = new MarkBinding(
            $owner,
            $key,
            $toolMark->version(),
            $occurrence,
            $origin->actorId,
            $origin->runId,
            $inboxId,
        );

        $snapshot = $this->snapshotOf($binding, $content);
        $preview = $content->preview->map($this->previews->subject(...));

        $line = $this->lineOf($toolMark, $content);

        return new MarkWrite(
            $origin,
            $owner,
            $key,
            $toolMark->version(),
            $source->step,
            $occurrence,
            CreateChatMarkData::ofAction($line),
            $preview,
            self::processIdOf($source),
            $snapshot,
            $content->openedRecord,
            $toolMark->isInline(),
        );
    }

    /**
     * The line of the action in its words, with the icon its content gives in place of the action's own.
     */
    private function lineOf(ToolMark $toolMark, MarkContent $content): MarkPreview
    {
        $line = $toolMark->preview();

        return new MarkPreview($line->title, $content->icon->getOrElse($line->icon));
    }

    /**
     * The one occurrence the source stands for, made by the journal from its moment and id: the saved hook call of a
     * request, one action, one record, one process, or one step of a run, such as start/<hook id>.
     */
    private static function occurrenceOf(ToolMark $toolMark, MarkSource $source): string
    {
        $prefix = match ($source->step) {
            MarkStep::Request => 'hook',
            MarkStep::Completed, MarkStep::Manual => 'action',
            MarkStep::Record => 'record',
            MarkStep::Process => 'process',
            MarkStep::Lifecycle => $toolMark->key(),
        };

        return "{$prefix}/{$source->id}";
    }

    /**
     * The process a process line shows; none for any other line.
     *
     * @param  MarkSource  $source
     * @return Option<string>
     */
    private static function processIdOf(MarkSource $source): Option
    {
        if ($source->step->isNot(MarkStep::Process)) {
            return None::create();
        }

        return new Some($source->id);
    }

    /**
     * The content sealed to the mark; none for a mark of public facts only.
     *
     * @param  MarkBinding  $binding
     * @param  MarkContent  $content
     * @return Option<string>
     */
    private function snapshotOf(MarkBinding $binding, MarkContent $content): Option
    {
        if ($content->payload === []) {
            return None::create();
        }

        return new Some($this->seal->sealed($binding, $content->payload));
    }

    /**
     * What the dialog of the mark's action reads; the summary alone when the action is gone or changed,
     * its dialog does not read this version, or the content does not open.
     */
    private function dialogOf(ChatMarkResource $mark, SealedContent $sealed): MarkDialogData
    {
        $binding = $sealed->binding;

        $toolMark = $this->toolMarks->markWithKey($binding->key)->filter(
            $this->isInstalledFor(?, $binding),
        );

        foreach ($toolMark as $installed) {
            if ($installed->dialog()->isEmpty()) {
                return MarkDialogData::facts($mark, []);
            }

            $reader = $this->container->make($installed->dialog()->get());

            $payload = $sealed->snapshot->flatMap($this->seal->opened(?, $binding));

            $isReadable = $reader instanceof MarkDialog
                && $reader->version() === $binding->version
                && $payload->isDefined();

            if ($isReadable) {
                return $reader->read($mark, $payload->get());
            }
        }

        return MarkDialogData::unavailable($mark);
    }

    /**
     * Whether the action is the one that wrote the binding: declared by the same domain, in the same version.
     */
    private function isInstalledFor(ToolMark $toolMark, MarkBinding $binding): bool
    {
        $isOwner = $this->toolMarks->ownerOfKey($binding->key)->select($binding->owner)->isDefined();

        return $isOwner && $toolMark->version() === $binding->version;
    }
}
