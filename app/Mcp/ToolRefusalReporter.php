<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Events\ToolRefused;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Transport\JsonRpcResponse;

/**
 * Raises that a tool refused a call or could not do it, once for each call, for the run the call came from.
 */
#[Scoped]
final class ToolRefusalReporter
{
    /**
     * What the driver sent with the call, such as its own id for it.
     *
     * @var array<string, mixed>
     */
    private array $meta = [];

    /**
     * Whether the refusal of the call was raised.
     */
    private bool $isRaised = false;

    public function __construct(private readonly CurrentRun $run, private readonly Dispatcher $events) {}

    /**
     * Begins a new call.
     *
     * @param  array<string, mixed>  $meta  what the driver sent with it
     */
    public function begin(array $meta): void
    {
        $this->meta = $meta;
        $this->isRaised = false;
    }

    /**
     * Raises the refusal with its reason. That of a sensitive tool only reaches the agent that called it.
     */
    public function report(Tool $tool, string $reason): void
    {
        $keptReason = SensitiveTool::isOn($tool::class) ? __('core.mcp.command_tool.refused') : $reason;

        $this->raise($tool->name(), $keptReason);
    }

    /**
     * Raises the refusal of a call of a tool the server does not have.
     */
    public function reportMissing(string $toolName, string $reason): void
    {
        $this->raise($toolName, $reason);
    }

    /**
     * Raises the refusal for the run the call came from.
     */
    private function raise(string $toolName, string $reason): void
    {
        $this->isRaised = true;

        foreach ($this->run->origin() as $origin) {
            $this->events->dispatch(new ToolRefused($toolName, $origin, $reason, $this->meta));
        }
    }

    /**
     * Raises the refusal when the answer is an error of which the tool itself raised none.
     */
    public function reportAnswer(Tool $tool, JsonRpcResponse $answer): void
    {
        $values = $answer->toArray();

        if ($this->isRaised || Arr::get($values, 'result.isError') !== true) {
            return;
        }

        $this->report($tool, (string) Arr::get($values, 'result.content.0.text'));
    }
}
