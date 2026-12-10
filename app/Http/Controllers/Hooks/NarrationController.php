<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Agents\Inputs\AgentNarrated;
use App\Drivers\Hooks\Data\HookResponse;
use App\Drivers\Hooks\DriverCapability;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Enums\RewriteSupport;
use App\Http\Hooks\AgentStateMachine;
use App\Http\Requests\Hooks\NarrationRequest;
use App\States\StackAccess;
use App\Support\StackOperationDeadline;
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
