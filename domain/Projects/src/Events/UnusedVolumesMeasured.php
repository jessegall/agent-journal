<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * The journal knows how much the unused volumes of earlier installs hold.
 */
final readonly class UnusedVolumesMeasured implements VolumeEvent {}
