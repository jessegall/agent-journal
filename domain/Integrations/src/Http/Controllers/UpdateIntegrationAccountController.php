<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\MachineLoginResponder;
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
    public function __construct(
        private CommandBus $commands,
        private MachineLoginResponder $responses,
    ) {}

    /**
     * Connects the account the code waits on with the token, and answers a short plain line.
     */
    public function __invoke(ConnectRequest $request): Response
    {
        $account = IntegrationAccount::query()->waitingOnCode($request->code())->option()
            ->filter(self::allowsCommandLine(...))
            ->getOrThrow(IntegrationAccountRefused::codeRefused());

        $data = UpdateIntegrationAccountData::new($request->code(), $request->key());

        $this->commands->dispatch(new UpdateIntegrationAccountCommand($account->id, $data));

        return $this->responses->taken();
    }

    /**
     * Whether the account's service lets a user connect it from the command line.
     */
    private static function allowsCommandLine(IntegrationAccount $account): bool
    {
        return $account->allowsCommandLine();
    }
}
