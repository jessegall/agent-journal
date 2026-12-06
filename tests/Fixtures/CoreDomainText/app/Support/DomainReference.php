<?php

declare(strict_types=1);

// Core that names the ExternalDomain domain in a string, which the class scan cannot see.
final class DomainReference
{
    public const string HANDLER = 'Domain\External\Support\RecordReader';
}
