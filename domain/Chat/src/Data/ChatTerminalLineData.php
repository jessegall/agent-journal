<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\Shell\Support\FolderRemover;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\ChatTerminalPrompt;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of the chat's terminal: a command its agent ran or a file it read, what it printed, and why the journal
 * refused it when it did.
 */
#[TypeScript]
final class ChatTerminalLineData extends JournalData implements Contextual
{
    /**
     * @param  string  $key
     * @param  ChatTerminalPrompt  $prompt
     * @param  string  $text
     * @param  Option<string>  $output  none while the command runs, when it printed nothing, and for a file
     * @param  Option<string>  $refusal
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  bool  $isOutputLeftOut  whether it printed something that is read when the line opens
     * @param  Option<string>  $processLabel
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly ChatTerminalPrompt $prompt,
        public readonly string $text,
        public readonly Option $output,
        public readonly Option $refusal,
        public readonly Option $contextMenu = new None(),
        public readonly bool $isOutputLeftOut = false,
        public readonly Option $processLabel = new None(),
    ) {}

    /**
     * The line of a command, a file read or a web page opened, its paths as read in the agent's working folder, or the tool's name for a call
     * that names neither. The whole text of a file or a page is left out.
     */
    public static function fromDriverRunToolCall(DriverRunToolCall $call): self
    {
        $request = $call->request;
        $named = $request->detail->orElse($request->toolName)->getOrElse($request->toolType->label());
        // A tool of the journal names no file but words, such as a title, which stay as they were written.
        $text = self::shownCommand($request, $named, $call);
        $prompt = ChatTerminalPrompt::of($request->toolType, $text);
        $isRead = $request->toolType->isOneOf(ToolType::Read, ToolType::Web);
        $output = $call->printed->filterNot(static fn (): bool => $isRead);

        return new self($request->id, $prompt, $text, $output, $request->refusal);
    }

    /**
     * The line with only the end of a longer output.
     */
    public function withOutputEnd(int $length): self
    {
        $output = $this->output->map(static function (string $printed) use ($length): string {
            if (Str::length($printed) <= $length) {
                return $printed;
            }

            return '…'.Str::substr($printed, -$length);
        });

        return clone ($this, ['output' => $output]);
    }

    /**
     * The line without what it printed, which says so when there was any.
     */
    public function withoutOutput(): self
    {
        return clone ($this, [
            'output' => None::create(),
            'isOutputLeftOut' => $this->output->isDefined(),
        ]);
    }

    /**
     * The line of a process the agent started in the background, with what it printed so far.
     */
    public static function fromProcessResource(ProcessResource $process): self
    {
        $text = FolderRemover::remove($process->command, $process->workingFolder);

        $output = $process->output->filterNot(
            static fn (string $printed): bool => Option::fromValue($printed)->isEmpty(),
        );

        $label = $process->number->map(
            static fn (int $number): string => __('core.process.number', ['number' => $number]),
        );

        return new self(
            $process->id,
            ChatTerminalPrompt::Shell,
            $text,
            $output,
            None::create(),
            processLabel: $label,
        );
    }

    /**
     * The line with the mark of its menu in the chat.
     */
    public function withContextMenu(MenuReferenceData $menu): self
    {
        return clone ($this, ['contextMenu' => new Some($menu)]);
    }

    /**
     * The text of the command as it is shown.
     */
    private static function shownCommand(
        DriverRunHookCallResource $request,
        string $named,
        DriverRunToolCall $call,
    ): string
    {
        if ($request->toolType->is(ToolType::Journal)) {
            return $named;
        }

        return FolderRemover::remove($named, $call->workingFolder);
    }
}
