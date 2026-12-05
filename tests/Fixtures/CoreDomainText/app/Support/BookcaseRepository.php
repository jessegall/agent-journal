<?php

declare(strict_types=1);

// Core that names the Library domain in a string, which the class scan cannot see.
final class BookcaseRepository
{
    public const string HANDLER = 'Domain\Library\Support\Shelves';
}
