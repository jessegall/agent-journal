<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;

/**
 * A link that lets a guest into a chat as it is sent out: its id alone.
 */
#[Generated('resource-shapes')]
final class GuestLinkResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}
