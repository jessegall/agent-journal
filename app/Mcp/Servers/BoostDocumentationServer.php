<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Support\Reflection\Reflector;
use Laravel\Boost\Mcp\Tools\SearchDocs;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Version('1.0.0')]
#[Name(self::SERVER_NAME)]
final class BoostDocumentationServer extends Server
{
    public const string SERVER_NAME = 'laravel-boost';

    public const string TOOL_CALL = 'mcp__'.self::SERVER_NAME.'__search-docs';

    public const string PATH = '/agent/mcp/boost';

    protected array $tools = [SearchDocs::class];

    public static function isAvailable(): bool
    {
        // @phpstan-ignore staticMethod.alreadyNarrowedType (Boost is a development package, absent from an installed journal)
        return Reflector::isExistingClass(SearchDocs::class);
    }
}
