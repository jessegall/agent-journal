<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Actors\Contracts\IdentityLinks;
use App\Bus\Answers\AnswerFrames;
use App\Events\Sessions\AccountUseChanged;
use App\Models\Agents\AgentSession;
use App\Models\Sessions\SessionProcess;
use App\Sessions\Enums\TransportProfileType;
use App\Values\MachineLogin;
use App\Values\SelectedAccount;
use Illuminate\Container\Attributes\Config;

/**
 * Inside the start's bus transaction, links the new session to the account it runs with, once and for good, and
 * registers its process start before any process exists; both commit with the session or neither does.
 */
final readonly class PendingStartRegistration
{
    public function __construct(
        private IdentityLinks $links,
        #[Config('journal.agents.transport_profile')]
        private string $transportProfile,
        private AnswerFrames $answers,
    ) {}

    /**
     * Registers the session's start on its login: a saved account is linked and its use announced; a machine's own
     * login keeps no account.
     */
    public function register(AgentSession $session, SelectedAccount|MachineLogin $login): SessionProcess
    {
        $transport = TransportProfileType::from($this->transportProfile);

        if ($login instanceof MachineLogin) {
            return SessionProcess::createForMachineLogin($session, $login, $transport);
        }

        $this->links->link($session, $login->record);
        $start = SessionProcess::createForAccount($session, $login, $transport);
        $this->answers->afterCommit(new AccountUseChanged($login->record));

        return $start;
    }
}
