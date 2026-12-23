<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Http\Requests\IntegrationScriptRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Http\Response;
use Illuminate\View\Factory;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The connect script of a waiting account, fetched with its one-time code and no session; any other code is not found.
 */
final readonly class ShowConnectScriptController
{
    /**
     * The view.
     */
    private const string VIEW = 'resources/views/github-handover-script.blade.php';

    public function __construct(
        private Factory $views,
        private InstallationAddress $address,
    ) {}

    /**
     * Answers the script that posts the GitHub CLI's token to the connect route.
     */
    public function __invoke(IntegrationScriptRequest $request, string $code): Response
    {
        IntegrationAccount::query()->waitingOnCode($code)->option()->filter(self::allowsCommandLine(...))
            ->getOrThrow(new NotFoundHttpException());

        $data = [
            'connectAddress' => $this->address->route('integrations.connect'),
            'code' => $code,
        ];

        $script = $this->views->file(dirname(__DIR__, 3).'/'.self::VIEW, $data)->render();

        return new Response($script, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Whether the account's service lets a user connect it from the command line.
     */
    private static function allowsCommandLine(IntegrationAccount $account): bool
    {
        return $account->allowsCommandLine();
    }
}
