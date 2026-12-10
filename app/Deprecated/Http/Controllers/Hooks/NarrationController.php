<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Hooks;

use App\Agents\Inputs\AgentNarrated;
use App\Deprecated\Drivers\Hooks\Data\HookResponse;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Deprecated\Http\Hooks\AgentStateMachine;
use App\Deprecated\Http\Requests\Hooks\NarrationRequest;
use App\Deprecated\States\StackAccess;
use App\Deprecated\Support\StackOperationDeadline;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class NarrationController
{
    public const string PROTOCOL = 'journal';

    public function __invoke(
        NarrationRequest $request,
        StackAccess $access,
        AgentStateMachine $machine,
        StackOperationDeadline $deadline,
    ): JsonResponse {
        $input = new AgentNarrated($access->hookIdentity(), $request->text());

        $capabilities = new DriverCapability(
            self::PROTOCOL,
            'journal/narration-v1',
            [$input->methodName()],
            RewriteSupport::NeedsApproval,
        );

        $reply = $machine->reply($input, $capabilities, $deadline, DriverReply::emptyObject(...));

        return new JsonResponse(HookResponse::from($reply));
    }
}
