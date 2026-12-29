<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

/**
 * What is read at a service for a screen.
 */
enum ProviderRead: string
{
    case Listing = 'listing';
    case Rights = 'rights';
    case Preview = 'preview';
    case Branches = 'branches';
}
