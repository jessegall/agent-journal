<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Seeds a chat's agent run and the tools it used, for the chat pages' tests.
 */
trait SeedsToolCalls
{
    /**
     * The folder the seeded runs work in.
     */
    protected const string RUN_FOLDER = '/projects/current';

    /**
     * Starts a run of the chat's agent in its folder and gives its id.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @param  string  $token
     * @param  class-string<Driver>  $driver
     * @param  DriverRunType  $type
     * @return string
     */
    protected function startChatRun(
        Actor $actor,
        string $inboxId,
        string $token = 'token',
        string $driver = StreamJsonDriver::class,
        DriverRunType $type = DriverRunType::Turn,
    ): string {
        $command = new CreateDriverRunCommand(
            $actor->actorId(),
            $inboxId,
            DriverRun::hashOf($token),
            $driver,
            $type,
            workingFolder: new Some(self::RUN_FOLDER),
        );

        return $this->dispatch($command)->id;
    }

    /**
     * Puts the run behind what follows, as a request of its driver does.
     */
    protected function enterChatRun(string $runId): void
    {
        $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());
    }

    /**
     * Records that the run's driver requested a tool, answered with the decision, and gives the hook call's id.
     */
    protected function useTool(
        string $runId,
        string $toolName,
        ToolType $type,
        string|null $detail = null,
        HookDecision $decision = HookDecision::Neutral,
    ): string {
        $call = new HookCall(
            'PreToolUse',
            [],
            $type,
            toolName: new Some($toolName),
            toolSummary: Option::fromValue($detail),
        );

        $response = new HookResponse($decision);

        return $this->dispatch(new RecordHookCallCommand($runId, $call, $response))->id;
    }

    /**
     * Records a tool request and the call made as it finished, both under the tool call's id.
     *
     * @param  string  $runId
     * @param  string  $toolCallId
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $response
     * @param  string  $toolName
     * @param  ToolType  $type
     */
    protected function finishTool(
        string $runId,
        string $toolCallId,
        array $input,
        array $response,
        string $toolName = 'Bash',
        ToolType $type = ToolType::Shell,
    ): void {
        $requestPayload = [
            'tool_use_id' => $toolCallId,
            'tool_input' => $input,
        ];

        $finishPayload = [
            'tool_use_id' => $toolCallId,
            'tool_response' => $response,
        ];

        $requestCall = new HookCall(
            'PreToolUse',
            $requestPayload,
            $type,
            toolName: new Some($toolName),
            toolSummary: Option::fromArraysValue($input, 'command'),
        );

        $finishCall = new HookCall('PostToolUse', $finishPayload, $type, toolName: new Some($toolName));

        $this->dispatch(new RecordHookCallCommand($runId, $requestCall, HookResponse::neutral()));
        $this->dispatch(new RecordHookCallCommand($runId, $finishCall, HookResponse::neutral()));
    }
}
