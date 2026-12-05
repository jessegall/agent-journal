<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use Laravel\Boost\Mcp\Tools\SearchDocs;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('laravel-boost')]
#[Version('1.0.0')]
final class BoostDocsServer extends Server
{
    public const string PATH = '/agent/mcp/boost';

    protected array $tools = [SearchDocs::class];

    public static function isAvailable(): bool
    {
        return class_exists(SearchDocs::class);
    }
}
