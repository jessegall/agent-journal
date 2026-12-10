<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Projects\Data\RepositoryImportData;

/**
 * An owner's account of a repository service as the Add project dialog shows it: connected as a login, or not, the
 * page to connect it on, and while none is connected, the address a pasted token is sent to and the address that
 * makes the one line handing a command-line login over.
 *
 * @deprecated
 */
#[TypeScript]
final class RepositoryAccountData extends Data
{
    public function __construct(
        public readonly bool $isConnected,
        public readonly string|Optional $login = new Optional(),
        public readonly string|Optional $connectHref = new Optional(),
        public readonly string|Optional $tokenAddress = new Optional(),
        public readonly string|Optional $handoverAddress = new Optional(),
        public readonly string|Optional $importAddress = new Optional(),
        public readonly RepositoryImportData|Optional $latestImport = new Optional(),
        public readonly string|Optional $signInAddress = new Optional(),
        public readonly string|Optional $signInPollAddress = new Optional(),
        public readonly string|Optional $signInCancelAddress = new Optional(),
        public readonly string|Optional $localCliAddress = new Optional(),
    ) {}

    /**
     * The connected account by its login, the page it is managed on, and where a picked repository is sent to be added.
     */
    public static function connectedAs(
        string $login,
        string $href,
        string $importAddress,
        RepositoryImportData|Optional $latestImport = new Optional(),
    ): self {
        return new self(true, $login, $href, importAddress: $importAddress, latestImport: $latestImport);
    }

    /**
     * No account is connected, and nothing here connects one.
     */
    public static function unconnected(): self
    {
        return new self(false);
    }

    /**
     * No account is connected yet: the page that connects one, where a pasted token goes, and what makes a handover.
     */
    public static function connectable(
        string $href,
        string $tokenAddress,
        string|Optional $handoverAddress,
        string|Optional $signInAddress = new Optional(),
        string|Optional $signInPollAddress = new Optional(),
        string|Optional $signInCancelAddress = new Optional(),
        string|Optional $localCliAddress = new Optional(),
    ): self {
        return new self(
            false,
            connectHref: $href,
            tokenAddress: $tokenAddress,
            handoverAddress: $handoverAddress,
            signInAddress: $signInAddress,
            signInPollAddress: $signInPollAddress,
            signInCancelAddress: $signInCancelAddress,
            localCliAddress: $localCliAddress,
        );
    }

    /**
     * The same account with no page to manage it on, for a setup step that offers no way out but Skip and Back.
     */
    public function withoutConnectPage(): self
    {
        return new self(
            $this->isConnected,
            $this->login,
            tokenAddress: $this->tokenAddress,
            handoverAddress: $this->handoverAddress,
            importAddress: $this->importAddress,
            latestImport: $this->latestImport,
            signInAddress: $this->signInAddress,
            signInPollAddress: $this->signInPollAddress,
            signInCancelAddress: $this->signInCancelAddress,
            localCliAddress: $this->localCliAddress,
        );
    }
}
