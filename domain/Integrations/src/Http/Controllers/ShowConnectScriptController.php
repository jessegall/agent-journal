<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\IntegrationsStore;
use Illuminate\Http\Response;
use Illuminate\View\Factory;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The connect script of a waiting account, fetched with its one-time code and no session; any other code is not found.
 */
final readonly class ShowConnectScriptController
{
    private const string VIEW = 'resources/views/github-handover-script.blade.php';

    public function __construct(private IntegrationsStore $integrations, private Factory $views) {}

    /**
     * Answers the script that posts the GitHub CLI's token to the connect route.
     */
    public function __invoke(string $code): Response
    {
        $this->integrations->findWaitingOnCode($code)->getOrThrow(new NotFoundHttpException());

        $data = [
            'connectAddress' => route('integrations.connect'),
            'code' => $code,
        ];

        $script = $this->views->file(dirname(__DIR__, 3).'/'.self::VIEW, $data)->render();

        return new Response($script, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
