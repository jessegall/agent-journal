<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalSectionRegistry::class)]
final class JournalSectionRegistryTest extends EngineTestCase
{
    public function test_every_setting_shows_on_a_page(): void
    {
        config(['app.env' => 'local']);

        $this->actingOwner();

        $sections = $this->app->make(JournalSectionRegistry::class);
        $groups = [...array_values($sections->all()), ...array_values($sections->diagnostics())];
        $ofDomains = $this->keysOfDomains();

        $unseen = array_filter(
            $this->app->make(SettingDeclarationRegistry::class)->all(),
            static fn (SettingDeclaration $setting): bool => ! in_array($setting->key, $ofDomains, true)
                && ! in_array($setting->group, $groups, true),
        );

        $this->assertSame([], array_column($unseen, 'key'), 'A setting needs a group of its page, or a domain.');
    }

    /**
     * The keys of the settings that show on the page of a domain.
     *
     * @return list<string>
     */
    private function keysOfDomains(): array
    {
        $domains = $this->app->make(DomainRegistry::class)->domains();

        return array_merge(...array_map(self::keysOf(...), $domains));
    }

    /**
     * The keys of the settings the domain declares.
     *
     * @return list<string>
     */
    private static function keysOf(Domain $domain): array
    {
        return array_column($domain->settings(), 'key');
    }
}
