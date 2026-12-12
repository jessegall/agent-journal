<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Drivers\HookPayload;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Dtos\DriverRunToolCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\Shell\Support\FolderRemover;
use Domain\Chat\Enums\ChatTerminalPrompt;
use Domain\Core\Agents\Models\Agent;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of the chat's terminal: a command its agent ran or a file it read, what it printed, and why the journal
 * refused it when it did.
 */
#[TypeScript]
final class ChatTerminalLineData extends JournalData
{
    /**
     * @param  Option<string>  $output  none while the command runs, when it printed nothing, and for a file
     * @param  Option<string>  $refusal
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly ChatTerminalPrompt $prompt,
        public readonly string $text,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $output,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $refusal,
    ) {}

    /**
     * The line of a command or a file read, its paths as read in the agent's working folder.
     */
    public static function fromDriverRunToolCall(DriverRunToolCall $call): self
    {
        $request = $call->request;
        $text = FolderRemover::remove($request->detail->getOrElse(''), [Agent::WORKING_FOLDER]);
        $prompt = ChatTerminalPrompt::of($request->toolType, $text);
        $output = $call->finish->filterNot(self::isFileRead(...))->flatMap(self::outputOf(...));

        return new self($request->id, $prompt, $text, $output, $request->refusal);
    }

    /**
     * The line of a process the agent started in the background, with what it printed so far.
     */
    public static function fromProcessResource(ProcessResource $process): self
    {
        $text = FolderRemover::remove($process->command, [Agent::WORKING_FOLDER]);
        $output = $process->output->filterNot(static fn (string $printed): bool => $printed === '');

        return new self($process->id, ChatTerminalPrompt::Shell, $text, $output, None::create());
    }

    /**
     * Whether the call read a file, whose whole text the terminal leaves out.
     */
    private static function isFileRead(DriverRunHookCallResource $finish): bool
    {
        return $finish->toolType === ToolType::Read;
    }

    /**
     * What the command printed; none when it printed nothing.
     *
     * @return Option<string>
     */
    private static function outputOf(DriverRunHookCallResource $finish): Option
    {
        $payload = HookPayload::fromArray($finish->payload);

        $printed = implode("\n", [$payload->responseText(), $payload->responseStdout(), $payload->responseStderr()]);

        return Option::fromValue(trim($printed))->filterNot(static fn (string $text): bool => $text === '');
    }
}
