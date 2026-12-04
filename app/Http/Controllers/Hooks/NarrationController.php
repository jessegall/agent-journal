<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Access\Exceptions\StackLockTimedOut;
use App\Agents\AgentStateMachine;
use App\Agents\Inputs\AgentNarrated;
use App\Drivers\Hooks\Data\HookFailure;
use App\Drivers\Hooks\Data\HookResponse;
use App\Drivers\Hooks\DriverCapabilities;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Enums\RewriteSupport;
use App\Drivers\Hooks\Exceptions\HookDigestChanged;
use App\Http\Requests\Hooks\NarrationRequest;
use App\States\Exceptions\HookIdentityExpired;
use App\States\Exceptions\IncomingWorkFailed;
use App\States\StackAccess;
use App\Support\StackOperationDeadline;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class NarrationController
{
    public const string PROTOCOL = 'journal';

    public function __invoke(
        NarrationRequest $request,
        StackAccess $access,
        AgentStateMachine $machine,
        StackOperationDeadline $deadline,
    ): JsonResponse {
        try {
            $input = new AgentNarrated($access->hookIdentity(), $request->text());

            $capabilities = new DriverCapabilities(
                self::PROTOCOL,
                'journal/narration-v1',
                [$input->methodName()],
                RewriteSupport::NeedsApproval,
            );

            $reply = $machine->reply($input, $capabilities, $deadline, DriverReply::emptyObject(...));
        } catch (HookIdentityExpired|HookDigestChanged $failure) {
            return $this->failure($failure->getMessage(), Response::HTTP_CONFLICT);
        } catch (StackLockTimedOut|IncomingWorkFailed $failure) {
            return $this->failure($failure->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(HookResponse::from($reply));
    }

    private function failure(string $message, int $status): JsonResponse
    {
        $body = HookFailure::from(['message' => $message]);

        return new JsonResponse($body, $status);
    }
}
