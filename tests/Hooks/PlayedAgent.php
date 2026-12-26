<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * One agent at work: which hook it sends next, and how long it pauses before that.
 */
final class PlayedAgent
{
    /**
     * The steps of a round, as they fell in a busy hour.
     */
    private const array ROUND = ['Bash', 'journal', 'Bash', 'journal', 'Bash', 'Read', 'Bash', 'journal'];

    private const string JOURNAL_TOOL = 'mcp__journal__tasks_index';

    private int $step = 0;

    private bool $isAtTool = false;

    private string $toolUseId = '';

    private readonly Randomizer $random;

    private readonly string $sessionId;

    /**
     * @param  string  $token
     * @param  int  $seed
     * @param  Option<string>  $inboxId  its chat with the user; none when nobody writes to it
     */
    public function __construct(
        public readonly string $token,
        int $seed,
        public readonly Option $inboxId = new None(),
    ) {
        $this->random = new Randomizer(new Mt19937($seed));
        $this->sessionId = (string) Str::uuid();
    }

    /**
     * What it sends before its work: the start of its session, its prompt, and the tool that gives it its overview.
     *
     * @return list<array<string, mixed>>
     */
    public function opening(): array
    {
        $overview = [
            'tool_name' => 'mcp__journal__overview_read',
            'tool_input' => [],
            'tool_use_id' => $this->newId(),
        ];

        return [
            $this->hook('SessionStart', ['source' => 'startup']),
            $this->hook('UserPromptSubmit', ['prompt' => 'Go on with your work.']),
            $this->hook('PreToolUse', $overview),
            $this->hook('PostToolUse', [
                ...$overview,
                'tool_response' => [[
                    'type' => 'text',
                    'text' => 'Your overview.',
                ]],
            ]),
        ];
    }

    /**
     * Its next hook. A tool that reads a file is told only at its end, as Claude Code does here.
     *
     * @return array<string, mixed>
     */
    public function nextHook(): array
    {
        $tool = self::ROUND[$this->step % count(self::ROUND)];

        if (! $this->isAtTool && $tool !== 'Read') {
            $this->isAtTool = true;
            $this->toolUseId = $this->newId();

            return $this->hook('PreToolUse', $this->toolFieldsOf($tool));
        }

        if ($tool === 'Read') {
            $this->toolUseId = $this->newId();
        }

        $hook = $this->hook('PostToolUse', [...$this->toolFieldsOf($tool), ...self::outputOf($tool)]);

        $this->isAtTool = false;
        $this->step++;

        return $hook;
    }

    /**
     * How long it waits before its next hook, in milliseconds: the time its tool takes, or the time it thinks.
     */
    public function pause(): int
    {
        if ($this->isAtTool) {
            return $this->random->getInt(150, 1500);
        }

        return $this->random->getInt(200, 3000);
    }

    /**
     * @param  string  $event
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function hook(string $event, array $fields): array
    {
        return [
            'session_id' => $this->sessionId,
            'transcript_path' => '/projects/current/transcript.jsonl',
            'cwd' => '/projects/current',
            'permission_mode' => 'bypassPermissions',
            'hook_event_name' => $event,
            ...$fields,
        ];
    }

    /**
     * @param  string  $tool
     * @return array<string, mixed>
     */
    private function toolFieldsOf(string $tool): array
    {
        return match ($tool) {
            'Bash' => [
                'tool_name' => 'Bash',
                'tool_input' => [
                    'command' => "ls -la src/part-{$this->step}",
                    'description' => 'List a folder',
                ],
                'tool_use_id' => $this->toolUseId,
            ],
            'Read' => [
                'tool_name' => 'Read',
                'tool_input' => ['file_path' => "/projects/current/src/File{$this->step}.php"],
                'tool_use_id' => $this->toolUseId,
            ],
            default => [
                'tool_name' => self::JOURNAL_TOOL,
                'tool_input' => ['page' => 1],
                'tool_use_id' => $this->toolUseId,
            ],
        };
    }

    /**
     * @param  string  $tool
     * @return array<string, mixed>
     */
    private static function outputOf(string $tool): array
    {
        $text = str_repeat("-rw-r--r-- 1 ada staff 1204 Dec 25 16:04 Shelf.php\n", 40);

        return match ($tool) {
            'Bash' => ['tool_response' => [
                'stdout' => $text,
                'stderr' => '',
                'interrupted' => false,
                'isImage' => false,
            ]],
            'Read' => ['tool_response' => [
                'type' => 'text',
                'file' => [
                    'filePath' => 'src/File.php',
                    'content' => $text,
                ],
            ]],
            default => ['tool_response' => [[
                'type' => 'text',
                'text' => '[]',
            ]]],
        };
    }

    private function newId(): string
    {
        return 'toolu_'.Str::random(24);
    }
}
