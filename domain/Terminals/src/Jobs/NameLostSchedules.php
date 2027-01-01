<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\Contracts\Notices;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

/**
 * Names the prompts an agent scheduled in the session of its driver, which a new start of the terminal can lose, so the
 * agent sets them again.
 */
final readonly class NameLostSchedules implements Job, ShouldQueue
{
    /**
     * The most prompts the notice names, the newest ones.
     */
    private const int PROMPTS_LIMIT = 10;

    /**
     * The most characters of a prompt it names.
     */
    private const int PROMPT_LENGTH_LIMIT = 300;

    /**
     * @param  string  $terminalChatId
     * @param  list<string>  $prompts
     */
    public function __construct(public string $terminalChatId, public array $prompts) {}

    /**
     * Gives the agent of the chat the notice, which starts a turn of it.
     */
    public function handle(TerminalAgentRunner $runner, Notices $notices): void
    {
        $lines = array_map(
            static fn (string $prompt): string => '- '.Str::limit(Str::squish($prompt), self::PROMPT_LENGTH_LIMIT),
            array_slice($this->prompts, -self::PROMPTS_LIMIT),
        );

        $text = __('terminals.lost_schedules.text', ['prompts' => implode("\n", $lines)]);

        foreach (TerminalChat::findById($this->terminalChatId) as $chat) {
            $notice = $notices->text($chat->agent_actor_id, $chat->inbox_id, $text);

            $runner->deliverText($notice);
        }
    }
}
