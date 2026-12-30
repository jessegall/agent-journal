<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Settings\Contracts\Settings;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateQuestion;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives what the journal offers a terminal that gave a sign: the digest of the files it has now, the question whether the
 * terminal takes them by itself, and the code to start again with. The terminal itself holds the yes of its user.
 */
#[Scoped]
final readonly class TerminalUpdateOffer
{
    /**
     * The setting that has terminals take newer files by themselves.
     */
    public const string SETTING = 'terminals.updates_by_themselves';

    /**
     * The header with the chat and the code a terminal starts again with.
     */
    public const string RESTART_HEADER = 'Journal-Restart';

    public function __construct(
        private Settings $settings,
        private TerminalUpdateLog $terminals,
        private RestartCodeStore $codes,
        private IdleAgentReader $idleAgents,
    ) {}

    /**
     * Whether terminals may take newer files by themselves.
     */
    public function isOn(): bool
    {
        return $this->settings->switchOf(self::SETTING);
    }

    /**
     * The headers of the answer to the sign; none once the setting is off.
     *
     * @param  TerminalChat  $chat
     * @param  TerminalUpdateData  $state
     * @param  string  $digest
     * @return array<string, string>
     */
    public function headersFor(TerminalChat $chat, TerminalUpdateData $state, string $digest): array
    {
        if (! $this->isOn()) {
            return [];
        }

        $headers = [TerminalSignRequest::DIGEST_HEADER => $digest];

        if ($state->canAsk && $this->isAsked($chat->driver_run_id)) {
            $headers[__('terminals.update_offer.question_header')] = 'yes';
        }

        if ($this->canStartAgain($chat, $state)) {
            $headers[self::RESTART_HEADER] = "{$chat->inbox_id}:{$this->codes->give($chat->id)}";
        }

        return $headers;
    }

    /**
     * Takes the question that waits for the terminal of the run, once; false when none does.
     */
    public function takeQuestionFor(DriverRunContract $run): bool
    {
        if (! $this->isOn() || ! $this->isAsked($run->id)) {
            return false;
        }

        foreach ($this->terminals->stateOf($run->id) as $state) {
            $this->terminals->note($run->id, $state->withQuestion(UpdateQuestion::Sent));
        }

        return true;
    }

    /**
     * Whether the chat requested the question and the terminal did not get it yet.
     */
    private function isAsked(string $runId): bool
    {
        return $this->terminals->stateOf($runId)
            ->filter(static fn (TerminalUpdateData $state): bool => $state->question->is(UpdateQuestion::Asked))
            ->isDefined();
    }

    /**
     * Whether the terminal starts again now: it has the files for it and the yes of its user, and its agent
     * stands between two turns.
     */
    private function canStartAgain(TerminalChat $chat, TerminalUpdateData $state): bool
    {
        return $state->needsRestart
            && ! $state->needsUpdate
            && $state->updatesByItself()
            && $chat->has_terminal_window
            && $this->idleAgents->isBetweenTurns($chat);
    }
}
