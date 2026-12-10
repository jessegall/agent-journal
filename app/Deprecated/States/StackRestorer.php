<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Sessions\States\Support\SessionBaseStateFactory;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Declarations\StateMethodRegistry;
use App\Deprecated\States\Exceptions\StackTooDeep;
use App\Deprecated\States\Exceptions\StateSchemaUnknown;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Deprecated\States\Support\StateLoading\StateBuilder;
use App\Deprecated\Support\Storage\FrameRecord;
use App\Deprecated\Support\Storage\FrameRecordList;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\States\StateMethodSelector;
use App\Deprecated\States\AgentStack;

/**
 * Rebuilds an agent's stack from its stored frames: the one ready bottom state and every state built from the values
 * its frame saved, finished ones included. Restoring reads no other row and removes, writes and calls nothing.
 *
 * @deprecated
 */
final readonly class StackRestorer
{
    public function __construct(
        private StateTypeCatalogue $types,
        private FrameFactory $factory,
        private StateBuilder $builder,
        private SessionBaseStateFactory $baseStates,
        private StateMethodSelector $selector = new StateMethodSelector(new StateMethodRegistry()),
    ) {}

    public function restore(FrameRecordList $records, StackTarget $target): AgentStack
    {
        $rooted = $this->baseStates->rooted($records, $target);
        $rooted->assertBottom();
        $frameRecords = $rooted->all();

        if ($this->exceedsStackDepth($frameRecords)) {
            throw StackTooDeep::for('a stored stack', AgentStack::DEPTH_LIMIT);
        }

        $frames = $this->restoreFrames($frameRecords);

        return new AgentStack($frames, $this->factory, $target, $this->selector);
    }

    /**
     * @param  list<FrameRecord>  $records
     * @return list<Frame>
     */
    private function restoreFrames(array $records): array
    {
        $frames = [];

        foreach ($records as $record) {
            $type = $this->types->registry()->get($record->typeKey);

            if ($this->hasDifferentSchemaVersion($record, $type)) {
                throw StateSchemaUnknown::for($record->description(), $type->schemaVersion);
            }

            $frames[] = Frame::restored($record, $this->builder->restore($type, $record->values), $type->isEnabled());
        }

        return $frames;
    }

    private function hasDifferentSchemaVersion(
        FrameRecord $record,
        RegisteredStateType $type,
    ): bool {
        return $record->schemaVersion !== $type->schemaVersion;
    }

    /** @param  array<array-key, mixed>  $frameRecords */
    private function exceedsStackDepth(array $frameRecords): bool
    {
        return count($frameRecords) > AgentStack::DEPTH_LIMIT;
    }
}
