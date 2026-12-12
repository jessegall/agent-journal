<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AttributeOrders;

/**
 * A mark with its attributes in either order.
 */
final class Mark
{
    #[\Override]
    #[\SensitiveParameter]
    #[\Deprecated(message: 'Use the note instead')]
    public string $note = '';

    #[\Override]
    #[\SensitiveParameter]
    public string $kept = '';
}
