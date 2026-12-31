<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\Option;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use App\Http\Pages\Contracts\SettingsSection;
use App\Http\Support\DomainSettingsAddress;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one domain of the journal, named by its key in the address.
 */
#[Scoped]
final class DomainRequest extends FormRequest
{
    /**
     * The name of the route value that holds the domain's key.
     */
    private const string PARAMETER = 'domain';

    /**
     * The key of the domain the address names, such as memory.
     */
    public function key(): string
    {
        return (string) $this->route(self::PARAMETER);
    }

    /**
     * The address the settings of the domain are found at now: the page of the section that holds them, or the one with
     * the name it chose when this one names it by its key.
     *
     * @return Option<string>
     */
    public function newerAddress(): Option
    {
        $domain = $this->domain();
        $isOld = DomainSettingsAddress::nameOf($domain) !== $this->key();

        return $this->container->make(JournalSectionRegistry::class)
            ->sectionHolding($domain)
            ->map(static fn (SettingsSection $section): string => route($section->routeName()))
            ->orElse(Option::when($isOld, DomainSettingsAddress::of($domain)));
    }

    /**
     * The domain the address names, on or off; not found when the journal lists no such domain or another one disables it.
     */
    public function domain(): Domain
    {
        $domains = $this->container->make(DomainRegistry::class);

        $named = array_find(
            $domains->switchableByTitle(),
            fn (Domain $domain): bool => DomainSettingsAddress::nameOf($domain) === $this->key(),
        );

        return Option::fromValue($named)
            ->orElse($domains->listedOf($this->key()))
            ->filter(static fn (Domain $domain): bool => $domains->isSwitchable($domain)
                || DomainFolder::isOfExtension($domain::class))
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * A page request has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
