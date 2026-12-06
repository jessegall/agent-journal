<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\PageSelection;

/**
 * Records which readers ran, so a test can prove a hidden prop called none.
 */
final class ReaderCallCounter
{
    /**
     * @var list<string>
     */
    public array $readers = [];
}
