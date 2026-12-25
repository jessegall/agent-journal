<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\SignIns\Dto\MachineLogin;
use App\Http\Responses\MachineLoginResponder;
use Domain\Integrations\Http\Requests\IntegrationScriptRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubSignInLine;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The connect script of a waiting account, fetched with its one-time code and no session; any other code is not found.
 */
final readonly class ShowConnectScriptController
{
    public function __construct(
        private MachineLoginResponder $responses,
        private GithubSignInLine $line,
        private InstallationAddress $address,
    ) {}

    /**
     * Answers the script that posts the GitHub CLI's token to the connect route.
     */
    public function __invoke(IntegrationScriptRequest $request, string $code): Response
    {
        IntegrationAccount::query()->waitingOnCode($code)->option()->filter(self::allowsCommandLine(...))
            ->getOrThrow(new NotFoundHttpException());

        $address = $this->address->route('integrations.connect');

        $login = new MachineLogin($this->line, GithubSignInLine::SERVICE_NAME, $address, $code);

        return $this->responses->script($login);
    }

    /**
     * Whether the account's service lets a user connect it from the command line.
     */
    private static function allowsCommandLine(IntegrationAccount $account): bool
    {
        return $account->allowsCommandLine();
    }
}
