<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The operations every driver offers, plus a key script.
 */
#[TypeScript]
enum DriverOperation: string
{
    case Deliver = 'deliver';
    case RequestTurn = 'request_turn';
    case ChangeModel = 'change_model';
    case ChangeEffort = 'change_effort';
    case Interrupt = 'interrupt';
    case Stop = 'stop';
    case KeyScript = 'key_script';
    case Navigate = 'navigate';
    case TakeControl = 'take_control';
    case CancelTake = 'cancel_take';
    case ReleaseControl = 'release_control';
    case TerminalInput = 'terminal_input';
    case DraftChoice = 'draft_choice';
    case CheckScreen = 'check_screen';
    case OpenPrivateEntry = 'open_private_entry';
    case PrivateInput = 'private_input';
    case CancelPrivateEntry = 'cancel_private_entry';
    // Asks the host to send again the ready report it keeps for the runtime's start (Check status).
    case ResendReadiness = 'resend_readiness';

    /**
     * Whether the operation changes the model or the effort the driver runs at.
     */
    public function changesASetting(): bool
    {
        return $this === self::ChangeModel || $this === self::ChangeEffort;
    }

    /**
     * The operations that act on the runtime itself rather than its turns; a host takes them before any other work.
     *
     * @return list<self>
     */
    public static function control(): array
    {
        return [
            self::Stop,
            self::Interrupt,
            self::ResendReadiness,
            ...self::terminalControl(),
        ];
    }

    /**
     * The operations a browser writer's grant sends to the host's input gate; their payload is cleared once the host
     * reports how they ended.
     *
     * @return list<self>
     */
    public static function terminalControl(): array
    {
        return [
            self::TakeControl,
            self::CancelTake,
            self::ReleaseControl,
            self::TerminalInput,
            self::DraftChoice,
            self::CheckScreen,
            self::OpenPrivateEntry,
            self::PrivateInput,
            self::CancelPrivateEntry,
        ];
    }

    public function isTerminalControl(): bool
    {
        return in_array($this, self::terminalControl(), true);
    }

    /**
     * Whether the operation sets the agent to work: a delivery, a turn request or a key script, which a held runtime waits for.
     */
    public function startsWork(): bool
    {
        return in_array($this, [self::Deliver, self::RequestTurn, self::KeyScript], true);
    }

    public function opensTurn(): bool
    {
        return in_array($this, [self::RequestTurn, self::Deliver], true);
    }
}
