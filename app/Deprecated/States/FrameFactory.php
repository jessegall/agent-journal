<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Contracts\FrameFactory as FrameFactoryContract;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Illuminate\Support\Str;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\States\AgentState;

/**
 * Wraps a pushed state in a new frame under a new frame id, entering at the server time of the push, of the type the
 * registry holds for its class.
 *
 * @deprecated
 */
final readonly class FrameFactory implements FrameFactoryContract
{
    public function __construct(
        private StateTypeCatalogue $types,
        private ServerClock $clock,
    ) {}

    public function frameOf(AgentState $state): Frame
    {
        $type = $this->types->registry()->typeOf($state);

        return new Frame(
            (string) Str::ulid(),
            $type->key,
            $state,
            $this->clock->now(),
            schemaVersion: $type->schemaVersion,
            isTypeEnabled: $type->isEnabled(),
        );
    }
}
