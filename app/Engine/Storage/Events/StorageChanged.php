<?php

declare(strict_types=1);

namespace App\Engine\Storage\Events;

/**
 * What the journal takes on the disk was measured or cleared, so a page that shows it reads it again.
 */
final readonly class StorageChanged implements StorageEvent {}
