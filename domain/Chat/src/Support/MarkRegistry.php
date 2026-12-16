<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\ActionMarkRegistry;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\WriteChatMark\WriteChatMarkCommand;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Dto\MarkBinding;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Dto\MarkWrite;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Container\Container;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The chat's side of the actions domains declare: it checks a mark's source against the action it names before the
 * mark is written, seals its private content, and opens one mark for one viewer through its action's dialog.
 */
final readonly class MarkRegistry
{
    /**
     * The keys of the chat's own actions.
     */
    public const string START = 'start';

    public const string COMPACT = 'compact';

    public const string DONE = 'done';

    public const string STOPPED = 'stopped';

    public const string PROCESS = 'chat.process';

    public function __construct(
        private ActionMarkRegistry $actions,
        private MarkPreviewFilter $previews,
        private MarkSeal $seal,
        private MarkSummary $summary,
        private InboxesApi $inboxes,
        private Container $container,
    ) {}

    /**
     * The command that writes the mark of the action with the key in the chat the source's run works in; none for a run
     * of anything but a chat that exists. A source that does not match the action is refused.
     *
     * @param  MarkSource  $source
     * @param  string  $key
     * @param  MarkContent  $content
     * @return Option<WriteChatMarkCommand>
     */
    public function commandOf(MarkSource $source, string $key, MarkContent $content): Option
    {
        $definition = $this->actions->definitionWithKey($key)
            ->filter(static fn (ActionDefinition $found): bool => self::isSourceOf($found, $source))
            ->getOrThrow(ChatMarkRefused::unknownSource());

        foreach (InboxSubject::inboxIdOf($source->origin->subject)->filter($this->inboxes->exists(...)) as $inboxId) {
            $write = $this->writeOf($definition, $source, $inboxId, $content);

            return new Some(new WriteChatMarkCommand($source->origin->actorId, $inboxId, $write));
        }

        return None::create();
    }

    /**
     * What the mark opens for the viewer: its public facts, and the content of its action's dialog when the action is
     * installed in the same version and the content opens; the summary alone when it does not. A mark from before marks
     * kept their source opens with its public facts.
     */
    public function read(ChatMark $mark, Actor $viewer): MarkDialogData
    {
        $public = $this->summary->publicDetails($mark);

        $dialog = $mark->binding()->map(
            fn (MarkBinding $binding): MarkDialogData => $this->dialogOf($mark, $binding, $viewer),
        );

        return $dialog->getOrCall(static fn (): MarkDialogData => MarkDialogData::facts($mark, []))
            ->withPublicFacts($public);
    }

    /**
     * Whether the mark is the chat's own line of a compaction, which stands across the whole conversation.
     */
    public function isBoundary(ChatMark $mark): bool
    {
        return $mark->isOfAction(ChatDomain::class, self::COMPACT);
    }

    /**
     * Whether the source is one the action names: its producer, its moment, and one of its tools or, for an action of
     * no tool, its own key.
     */
    private static function isSourceOf(ActionDefinition $definition, MarkSource $source): bool
    {
        $isAction = in_array($source->action, $definition->tools, true)
            || ($definition->tools === [] && $source->action === $definition->key());

        return $definition->writer === $source->writer
            && $definition->step()->is($source->step)
            && $isAction;
    }

    /**
     * The checked mark of the action for the source in the chat, with its content sealed to it.
     */
    private function writeOf(
        ActionDefinition $definition,
        MarkSource $source,
        string $inboxId,
        MarkContent $content,
    ): MarkWrite {
        $key = $definition->key();
        $owner = $this->actions->ownerOfKey($key)->get();
        $occurrence = self::occurrenceOf($definition, $source);
        $origin = $source->origin;

        $binding = new MarkBinding(
            $owner,
            $key,
            $definition->version,
            $occurrence,
            $origin->actorId,
            $origin->runId,
            $inboxId,
        );

        $snapshot = $this->snapshotOf($binding, $content);
        $preview = $this->previews->subject($content->preview);
        $data = CreateChatMarkData::ofAction($definition->preview());
        $processId = self::processIdOf($source);

        return new MarkWrite(
            $origin,
            $owner,
            $key,
            $definition->version,
            $source->step,
            $occurrence,
            $processId,
            $preview,
            $data,
            $snapshot,
        );
    }

    /**
     * The one occurrence the source stands for, made by the journal from its moment and id: the saved hook call of a
     * request, one action, one record, one process, or one step of a run, such as start/<hook id>.
     */
    private static function occurrenceOf(ActionDefinition $definition, MarkSource $source): string
    {
        $prefix = match ($source->step) {
            MarkStep::Request => 'hook',
            MarkStep::Completed, MarkStep::Manual => 'action',
            MarkStep::Record => 'record',
            MarkStep::Process => 'process',
            MarkStep::Lifecycle => $definition->key(),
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
     * What the dialog of the mark's action reads for the viewer; the summary alone when the action is gone or changed,
     * its dialog does not read this version, or the content does not open.
     */
    private function dialogOf(ChatMark $mark, MarkBinding $binding, Actor $viewer): MarkDialogData
    {
        $definition = $this->actions->definitionWithKey($binding->key)->filter(
            fn (ActionDefinition $found): bool => $this->isInstalledFor($found, $binding),
        );

        foreach ($definition as $installed) {
            if ($installed->dialog === null) {
                return MarkDialogData::facts($mark, []);
            }

            $reader = $this->container->make($installed->dialog);

            $payload = $mark->snapshot->flatMap(
                fn (string $sealed): Option => $this->seal->opened($sealed, $binding),
            );

            $isReadable = $reader instanceof MarkDialog
                && $reader->version() === $binding->version
                && $payload->isDefined();

            if ($isReadable) {
                return $reader->read($mark, $viewer, $payload->get());
            }
        }

        return MarkDialogData::unavailable($mark);
    }

    /**
     * Whether the action is the one that wrote the binding: declared by the same domain, in the same version.
     */
    private function isInstalledFor(ActionDefinition $definition, MarkBinding $binding): bool
    {
        $isOwner = $this->actions->ownerOfKey($binding->key)->select($binding->owner)->isDefined();

        return $isOwner && $definition->version === $binding->version;
    }
}
