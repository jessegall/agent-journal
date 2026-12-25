<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Settings;

use App\Http\Pages\Contracts\SettingsSection;
use App\Http\Support\OwnerCheck;
use Domain\JournalLinks\Models\JournalTunnel;
use Override;

/**
 * The section of the settings about the address other journals reach this one at, for the owners of the journal.
 */
final readonly class TunnelsSection implements SettingsSection
{
    /**
     * The name of the route of its page.
     */
    public const string ROUTE = 'settings.tunnels';

    public function __construct(private OwnerCheck $owner) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routeName(): string
    {
        return self::ROUTE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('journal-links.tunnels.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isShown(): bool
    {
        return $this->owner->passes();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function needsUser(): bool
    {
        return JournalTunnel::query()
            ->turnedOn()
            ->option()
            ->filter(static fn (JournalTunnel $tunnel): bool => $tunnel->needsUser())
            ->isDefined();
    }
}
