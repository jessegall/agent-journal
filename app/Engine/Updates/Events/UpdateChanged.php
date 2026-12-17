<?php

declare(strict_types=1);

namespace App\Engine\Updates\Events;

/**
 * The update the host updater runs started, moved to another step or ended.
 */
final readonly class UpdateChanged implements UpdateEvent {}
