<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Settings\Contracts\Settings;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;

/**
 * Gives what the journal offers a terminal that gave a sign: the digest of the files it has now, the question whether the
 * terminal takes them by itself, and the code to start again with. The terminal itself holds the yes of its user.
 */
final readonly class TerminalUpdateOffer
{
    /**
     * The setting that has terminals take newer files by themselves.
     */
    public const string SETTING = 'terminals.updates_by_themselves';

    /**
     * The header with the yes to the question the chat requested.
     */
    public const string QUESTION_HEADER = 'Journal-Asks-Updates';

    /**
     * The header with the chat and the code a terminal starts again with.
     */
    public const string RESTART_HEADER = 'Journal-Restart';

    public function __construct(
        private Settings $settings,
        private TerminalBundle $bundle,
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
     * @return array<string, string>
     */
    public function headersFor(TerminalChat $chat, TerminalUpdateData $state): array
    {
        if (! $this->isOn()) {
            return [];
        }

        $headers = [TerminalSignRequest::DIGEST_HEADER => $this->bundle->digest()];

        if ($state->canAsk && $this->isAsked($chat)) {
            $headers[self::QUESTION_HEADER] = 'yes';
        }

        if ($this->canStartAgain($chat, $state)) {
            $headers[self::RESTART_HEADER] = "{$chat->inbox_id}:{$this->codes->give($chat->id)}";
        }

        return $headers;
    }

    /**
     * Whether somebody requested the question in the chat since the last sign.
     */
    private function isAsked(TerminalChat $chat): bool
    {
        return $this->terminals->stateOf($chat->driver_run_id)
            ->filter(static fn (TerminalUpdateData $state): bool => $state->isAsked)
            ->isDefined();
    }

    /**
     * Whether the terminal starts again now: it has the files for it and the yes of its user, and nothing of its agent
     * runs or waits.
     */
    private function canStartAgain(TerminalChat $chat, TerminalUpdateData $state): bool
    {
        return $state->needsRestart
            && ! $state->needsUpdate
            && $state->updatesByItself()
            && $chat->parent_actor_id->isEmpty()
            && $this->idleAgents->isIdle($chat, minutes: 0);
    }
}
