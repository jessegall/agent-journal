<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Support\FolderRemover;
use Domain\Chat\Support\ToolUseLabel;
use Domain\Core\Agents\Models\Agent;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent started doing, as a chat's status line shows it: the program it runs and the arguments after it.
 */
#[TypeScript]
final class ChatAgentActivityData extends JournalData
{
    /**
     * @param  Option<string>  $arguments  none for a program run without arguments
     */
    public function __construct(
        public readonly string $key,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $program,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $arguments,
    ) {}

    /**
     * The command a cache entry kept as plain values, since the cache restores no objects.
     *
     * @param  array{key: string, actorId: string, program: string, arguments: string|null}  $stored
     * @return self
     */
    public static function fromStored(array $stored): self
    {
        $arguments = Option::fromValue($stored['arguments']);

        return new self($stored['key'], $stored['actorId'], $stored['program'], $arguments);
    }

    /**
     * The tool an agent requested, with the words of its input as read in the agent's working folder.
     */
    public static function ofTool(string $key, HookCalled $call): self
    {
        $program = ToolUseLabel::nameOf($call->toolName);
        $arguments = $call->detail->map(self::withoutWorkingFolder(...));

        return new self($key, $call->actorId, $program, $arguments);
    }

    /**
     * The text without the agents' working folder.
     */
    private static function withoutWorkingFolder(string $text): string
    {
        return FolderRemover::remove($text, [Agent::WORKING_FOLDER]);
    }
}
