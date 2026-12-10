<?php

declare(strict_types=1);

namespace Domain\Scripts\Providers\Support;

use App\Deprecated\Domains\Contracts\DomainBootstrapper;
use App\Deprecated\Domains\DomainEntry;
use Domain\Scripts\Contracts\ScriptKeywordProvider;
use Domain\Scripts\Contracts\ScriptKeywordRegistry;
use Domain\Scripts\Contracts\ScriptObjectProvider;
use Domain\Scripts\Contracts\ScriptObjectRegistry;

/**
 * @deprecated
 */
final readonly class ScriptDefinitionsBootstrapper implements DomainBootstrapper
{
    public function __construct(
        private ScriptObjectRegistry $objects,
        private ScriptKeywordRegistry $keywords,
    ) {}

    public function __invoke(DomainEntry $domain): void
    {
        $this->registerObjects($domain);
        $this->registerKeywords($domain);
    }

    private function registerObjects(DomainEntry $domain): void
    {
        if (! $this->providesScriptObjects($domain)) {
            return;
        }

        foreach ($domain->domain->scriptObjects() as $class) {
            $this->objects->registerOwned($domain->name, $class);
        }
    }

    private function registerKeywords(DomainEntry $domain): void
    {
        if (! $this->providesScriptKeywords($domain)) {
            return;
        }

        foreach ($domain->domain->scriptKeywords() as $keyword) {
            $this->keywords->registerOwned($domain->name, $keyword);
        }
    }

    /** @phpstan-assert-if-true ScriptObjectProvider $domain->domain */
    private function providesScriptObjects(DomainEntry $domain): bool
    {
        return $domain->domain instanceof ScriptObjectProvider;
    }

    /** @phpstan-assert-if-true ScriptKeywordProvider $domain->domain */
    private function providesScriptKeywords(DomainEntry $domain): bool
    {
        return $domain->domain instanceof ScriptKeywordProvider;
    }
}
