<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * The unused volumes were deleted at the user's request.
 */
final readonly class UnusedVolumesDeleted implements VolumeEvent {}
