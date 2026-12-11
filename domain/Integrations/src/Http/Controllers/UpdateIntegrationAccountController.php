<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\KeyedActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\ConnectRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Http\Response;

/**
 * Where the connect script posts its token: it needs no session, and refuses a code that is not valid. It runs as the
 * actor the waiting account belongs to.
 */
final readonly class UpdateIntegrationAccountController
{
    private const int REFUSED = 403;

    public function __construct(private CommandBus $commands) {}

    /**
     * Connects the account the code waits on with the token, and answers a short plain line.
     */
    public function __invoke(ConnectRequest $request): Response
    {
        try {
            $account = IntegrationAccount::findWaitingOnCode($request->code())
                ->getOrThrow(IntegrationAccountRefused::codeRefused());

            $actor = new KeyedActor($account->actor_id);
            $data = new UpdateIntegrationAccountData($request->code(), $request->token());

            $this->commands->dispatch(new UpdateIntegrationAccountCommand($account->id, $data));
        } catch (IntegrationAccountRefused $refused) {
            return new Response($refused->refusal, self::REFUSED, ['Content-Type' => 'text/plain']);
        }

        return new Response('Connected.', 200, ['Content-Type' => 'text/plain']);
    }
}
