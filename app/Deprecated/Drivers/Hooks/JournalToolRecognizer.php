<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Agents\Contracts\Domains\JournalToolNameList;
use App\Deprecated\Drivers\Exceptions\UnsupportedHook;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;

/**
 * Recognizes a driver's calls to the journal's own MCP server: a tool named mcp__journal__<name> for exactly a name
 * the journal offers, and a resource read that names the journal server and a journal://v1 address. Any other server
 * or address is refused; an mcp__ prefix alone is never trusted.
 *
 * @deprecated
 */
final readonly class JournalToolRecognizer
{
    private const string TOOL_PREFIX = 'mcp__journal__';

    private const string SERVER = 'journal';

    private const string RESOURCE_SCHEME = 'journal://v1/';

    public function __construct(private JournalToolNameList $names) {}

    public function names(string $toolName): bool
    {
        if (! $this->hasJournalToolPrefix($toolName)) {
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

        if (! $this->isJournalResource($server, $uri)) {
            $tool = $hookInput->toolNameText();

            throw UnsupportedHook::forResource($driver, $tool);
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

    private function hasJournalToolPrefix(string $toolName): bool
    {
        return str_starts_with($toolName, self::TOOL_PREFIX);
    }

    private function isJournalResource(string|null $server = null, string|null $uri = null): bool
    {
        return $server === self::SERVER && $uri !== null && str_starts_with($uri, self::RESOURCE_SCHEME);
    }
}
