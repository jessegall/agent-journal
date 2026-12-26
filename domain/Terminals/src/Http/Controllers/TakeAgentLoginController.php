<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Data\AgentLoginData;
use Domain\Terminals\Http\Requests\AgentLoginRequest;
use Domain\Terminals\Support\AgentLoginKey;
use Domain\Terminals\Support\AgentLoginReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final readonly class TakeAgentLoginController
{
    public function __construct(private AgentLoginKey $keys, private AgentLoginReader $logins) {}

    /**
     * The login the child agent of the run takes its next turn with, or no content for the user's own. Refused without
     * the key its launcher got, also for the shell commands of the child agent.
     */
    public function __invoke(AgentLoginRequest $request): Response|JsonResponse
    {
        $runId = ActAsDriverRun::runOf($request)->id;

        if (! $this->keys->isOf($runId, $request->string('key')->value())) {
            return new Response(status: Response::HTTP_FORBIDDEN);
        }

        foreach ($this->logins->loginOf($runId) as $login) {
            return self::responseWith($login);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * The response that carries the login, which nothing on its way may keep.
     */
    private static function responseWith(AgentLoginData $login): JsonResponse
    {
        return new JsonResponse($login, headers: ['Cache-Control' => 'no-store']);
    }
}
