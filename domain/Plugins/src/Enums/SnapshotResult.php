<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

/**
 * How taking a snapshot of a checkout for a check ended.
 */
enum SnapshotResult: string
{
    case Captured = 'captured';
    case Changing = 'changing';
    case UnsupportedSource = 'unsupported-source';
    case Unavailable = 'unavailable';
    case TooLarge = 'too-large';
}
