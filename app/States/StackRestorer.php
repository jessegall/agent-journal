<?php

declare(strict_types=1);

namespace App\States;

use App\Sessions\States\Support\SessionStateLifecycle;
use App\States\Contracts\FrameFactory;
use App\States\Data\StackTarget;
use App\States\Declarations\StateMethods;
use App\States\Exceptions\StackTooDeep;
use App\States\Exceptions\StateSchemaUnknown;
use App\States\Frames\Frame;
use App\States\Support\StateLoading\StateBuilder;
use App\Support\Storage\FrameRecords;

/**
 * Rebuilds an agent's stack from its stored frames: the one ready bottom state and every state built from the values
 * its frame saved, finished ones included. Restoring reads no other row and removes, writes and calls nothing.
 */
final readonly class StackRestorer
{
    public function __construct(
        private StateTypes $types,
        private FrameFactory $factory,
        private StateBuilder $builder,
        private SessionStateLifecycle $lifecycle,
        private StateMethodSelector $selector = new StateMethodSelector(new StateMethods()),
    ) {}

    public function restore(FrameRecords $records, StackTarget $target): AgentStack
    {
        $records = $this->lifecycle->rooted($records, $target);
        $records->checkBottom();
        $frameRecords = $records->all();

        if (count($frameRecords) > AgentStack::DEPTH_LIMIT) {
            throw StackTooDeep::for('a stored stack', AgentStack::DEPTH_LIMIT);
        }

        $frames = [];

        foreach ($frameRecords as $record) {
            $type = $this->types->registry()->get($record->typeKey);

            if ($record->schemaVersion !== $type->schemaVersion) {
                throw StateSchemaUnknown::for($record->description(), $type->schemaVersion);
            }

            $frames[] = Frame::restored($record, $this->builder->restore($type, $record->values), $type->isEnabled());
        }

        return new AgentStack($frames, $this->factory, $target, $this->selector);
    }
}
