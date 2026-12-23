<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Data\SubagentLoginData;
use Domain\Terminals\Http\Requests\SubagentLoginRequest;
use Domain\Terminals\Support\SubagentLoginKey;
use Domain\Terminals\Support\SubagentLoginReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final readonly class TakeSubagentLoginController
{
    public function __construct(private SubagentLoginKey $keys, private SubagentLoginReader $logins) {}

    /**
     * The login the subagent of the run takes its next turn with, or no content for the user's own. Refused without the
     * key its launcher got, also for the shell commands of the subagent.
     */
    public function __invoke(SubagentLoginRequest $request): Response|JsonResponse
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
    private static function responseWith(SubagentLoginData $login): JsonResponse
    {
        return new JsonResponse($login, headers: ['Cache-Control' => 'no-store']);
    }
}
