<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Attributes;

use Attribute;

/**
 * Marks a tool that changes a message or its reactions as the actor who uses it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WritesMessage {}
