<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\StackRestorer;
use Illuminate\Contracts\Foundation\Application;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;

/**
 * The stored stack of one target as the engine restores it, read fresh on each call.
 */
final readonly class StateStack
{
    public function __construct(private Application $app, public StackTarget $target) {}

    public function stack(): AgentStack
    {
        $record = AgentStackRecord::query()->withoutGlobalScopes()->forTarget($this->target)->sole();

        return $this->app->make(StackRestorer::class)->restore($record->frames, $record->target);
    }

    /**
     * The one frame of the state's type and subject on the stack, live or finished.
     */
    public function onlyFrameOf(AgentState $state): Frame
    {
        $sought = $this->app->make(FrameFactory::class)->frameOf($state);
        $frames = array_values(
            array_filter($this->stack()->frames(), fn (Frame $frame) => $frame->isFor($sought)),
        );

        if (count($frames) !== 1) {
            throw FixtureRefused::notOneFrame($sought->typeKey, count($frames));
        }

        return $frames[0];
    }
}
