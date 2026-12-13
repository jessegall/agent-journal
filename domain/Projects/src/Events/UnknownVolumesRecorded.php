<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * An inspection wrote down which volumes need a look.
 */
final readonly class UnknownVolumesRecorded implements VolumeEvent {}
