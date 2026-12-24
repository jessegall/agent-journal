<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Laravel\Mcp\Client\Exceptions\AuthorizationRequiredException;
use Throwable;

/**
 * Thrown when the tools of a remote MCP server cannot be read.
 */
final class RemoteMcpRefused extends DomainRefusal
{
    /**
     * The code of a server that wants a sign-in first.
     */
    public const string SIGN_IN_NEEDED = 'remote_mcp.sign_in';

    /**
     * The code of an address that does not answer as a server.
     */
    private const string UNREADABLE = 'remote_mcp.unreadable';

    /**
     * The form field of the server's address.
     */
    private const string ADDRESS = 'spec';

    /**
     * Whether the server wants another sign-in than it got.
     */
    public function isSignedOut(): bool
    {
        return $this->refusal === self::SIGN_IN_NEEDED;
    }

    /**
     * Whether no server answers at the address.
     */
    public function isUnreachable(): bool
    {
        return $this->refusal === self::UNREADABLE;
    }

    /**
     * A server that shows its tools only to who is signed in.
     */
    public static function signInNeeded(AuthorizationRequiredException $required): self
    {
        return new self(self::SIGN_IN_NEEDED, __('integrations.remote_mcp_refused.sign_in'), self::ADDRESS, $required);
    }

    /**
     * An address that does not answer as an MCP server over HTTP.
     */
    public static function unreadable(Throwable $cause): self
    {
        return new self(self::UNREADABLE, __('integrations.remote_mcp_refused.unreadable'), self::ADDRESS, $cause);
    }

    /**
     * A server with more tools than are read.
     */
    public static function tooManyTools(int $limit): self
    {
        return new self(
            'remote_mcp.tools',
            __('integrations.remote_mcp_refused.tools', ['limit' => $limit]),
            self::ADDRESS,
        );
    }

    /**
     * A server whose own way to sign in does not work with the journal.
     */
    public static function signInFailed(Throwable $cause): self
    {
        return new self(
            'remote_mcp.sign_in_failed',
            __('integrations.remote_mcp_refused.sign_in_failed'),
            previous: $cause,
        );
    }
}
