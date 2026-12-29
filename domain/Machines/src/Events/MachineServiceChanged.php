<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * The connection service went silent or was heard again.
 */
final readonly class MachineServiceChanged implements MachineEvent, MachineServiceEvent {}
