<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * The agents of a profile get an instruction they did not get, or no longer get one.
 */
#[RequiresOptionalDomain(InstructionsDomain::class)]
final readonly class ProfileInstructionSwitched extends ProfileUpdated {}
