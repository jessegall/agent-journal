<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Mcp\Models\RetainedPage;
use App\Messages\Models\Message;
use App\Deprecated\Records\MorphAliasMap;
use Domain\Tasks\Models\TaskRun;
use Illuminate\Database\Eloquent\Relations\Relation;
use Tests\Architecture\TestCase;

/**
 * A model's link type is its morph alias, worked out from its namespace and never written by hand: the application
 * enforces the map MorphAliasMap builds from the core and domain model folders.
 */
final class MorphAliasesTest extends TestCase
{
    public function test_an_alias_names_the_namespace_of_its_model(): void
    {
        $this->assertSame('core.messages.message', Message::linkType());
        $this->assertSame('core.mcp.retained-page', new RetainedPage()->getMorphClass());
        $this->assertSame('tasks.task-run', new TaskRun()->getMorphClass());
    }

    public function test_every_model_of_the_model_folders_has_its_alias(): void
    {
        $models = [...MorphAliasMap::core()];

        foreach ($this->app->make(DomainRegistry::class)->all() as $domain) {
            $models = [...$models, ...MorphAliasMap::ofDomain($domain)];
        }

        $missing = [];

        foreach ($models as $alias => $class) {
            if (Relation::getMorphedModel($alias) !== $class) {
                $missing[] = "{$class} is not in the morph map as {$alias}";
            }
        }

        $this->assertNotEmpty($models);
        $this->assertNoResults($missing);
    }
}
