<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Agents\Contracts\Domains\JournalToolNameList;
use App\Drivers\Exceptions\UnsupportedHook;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Support\Inputs\Data\DriverToolInput;

/**
 * Recognizes a driver's calls to the journal's own MCP server: a tool named mcp__journal__<name> for exactly a name
 * the journal offers, and a resource read that names the journal server and a journal://v1 address. Any other server
 * or address is refused; an mcp__ prefix alone is never trusted.
 */
final readonly class JournalToolRecognizer
{
    private const string TOOL_PREFIX = 'mcp__journal__';

    private const string SERVER = 'journal';

    private const string RESOURCE_SCHEME = 'journal://v1/';

    public function __construct(private JournalToolNameList $names) {}

    public function names(string $toolName): bool
    {
        if (! str_starts_with($toolName, self::TOOL_PREFIX)) {
            return false;
        }

        $prefixLength = strlen(self::TOOL_PREFIX);
        $name = substr($toolName, $prefixLength);

        return in_array($name, $this->names->toolNames(), true);
    }

    /**
     * Refuses a resource call that names another server or an address outside the journal's.
     *
     * @throws UnsupportedHook
     */
    public function assertJournalResource(string $driver, HookPayload $hookInput): void
    {
        $arguments = $hookInput->toolArguments();
        $server = self::argumentOr($arguments, 'server', self::SERVER);
        $uri = self::argumentOr($arguments, 'uri', self::RESOURCE_SCHEME);

        if ($server !== self::SERVER || $uri === null || ! str_starts_with($uri, self::RESOURCE_SCHEME)) {
            throw UnsupportedHook::forResource($driver, $hookInput->toolNameText());
        }
    }

    /**
     * The text of a tool argument, or what stands for it when the call leaves it out.
     */
    private static function argumentOr(DriverToolInput $arguments, string $name, string $fallback): string|null
    {
        if (! $arguments->hasArgument($name)) {
            return $fallback;
        }

        return $arguments->textArgument($name);
    }
}
