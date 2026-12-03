<?php

declare(strict_types=1);

namespace App\Support\Bootstrappers;

use App\Scripts\Contracts\ScriptKeywordProvider;
use App\Scripts\Contracts\ScriptKeywordRegistry;
use App\Scripts\Contracts\ScriptObjectProvider;
use App\Scripts\Contracts\ScriptObjectRegistry;
use App\Support\Contracts\Domains\DomainBootstrapper;
use App\Support\DomainEntry;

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
        if (! $domain->domain instanceof ScriptObjectProvider) {
            return;
        }

        foreach ($domain->domain->scriptObjects() as $class) {
            $this->objects->registerOwned($domain->name, $class);
        }
    }

    private function registerKeywords(DomainEntry $domain): void
    {
        if (! $domain->domain instanceof ScriptKeywordProvider) {
            return;
        }

        foreach ($domain->domain->scriptKeywords() as $keyword) {
            $this->keywords->registerOwned($domain->name, $keyword);
        }
    }
}
