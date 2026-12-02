<?php

declare(strict_types=1);

namespace Tests\Unit\Profiles;

use App\Profiles\Data\ProfileKey;
use App\Scripts\Data\ProfileRevisionReference;
use App\Scripts\Data\ScriptContext;
use App\Scripts\Data\WorkspaceReadReference;
use App\Scripts\Exceptions\ScriptDefinitionRefused;
use App\Scripts\ScriptKeywordRegistry;
use App\Scripts\ScriptObjectRegistry;
use App\States\Data\WorkReference;
use App\Support\ActorReference;
use App\Support\Bootstrap\Contracts\Domains\DomainAvailability;
use App\Support\Bootstrappers\ScriptDefinitionsBootstrapper;
use App\Support\DomainEntry;
use App\Support\Files\Contracts\WorkspaceReader;
use App\Support\Objects\WorkspaceScriptObject;
use Tests\Fixtures\Scripts\ExampleScriptObject;
use Tests\Fixtures\Scripts\InvalidScriptObject;
use Tests\Fixtures\Scripts\ScriptFixtureDomain;
use Tests\TestCase;

final class ScriptDefinitionsTest extends TestCase
{
    public function test_workspace_members_are_reflected_without_resolving_the_workspace_reader(): void
    {
        $objects = $this->app->make(ScriptObjectRegistry::class);
        $workspace = $objects->get('workspace');
        $names = array_keys($workspace->members);
        sort($names);

        $this->assertSame(['available', 'clean', 'dirty'], $names);
        $this->assertSame('workspace.status', $workspace->members['dirty']->read->key);
        $this->assertFalse($this->app->resolved(WorkspaceReader::class));
        $this->assertThrows(fn () => $objects->register(WorkspaceScriptObject::class), ScriptDefinitionRefused::class);
        $this->assertThrows(fn () => $objects->register(InvalidScriptObject::class), ScriptDefinitionRefused::class);
    }

    public function test_disabled_domains_keep_their_definition_metadata_without_allowing_evaluation(): void
    {
        $domain = DomainEntry::fromClass(ScriptFixtureDomain::class);
        $this->assertContains(ScriptDefinitionsBootstrapper::class, $domain->domain->bootSteps());
        $this->app->make(ScriptDefinitionsBootstrapper::class)($domain);
        $this->mock(DomainAvailability::class)->shouldReceive('isEnabled')->with($domain->name)->andReturn(false);
        $objects = $this->app->make(ScriptObjectRegistry::class);
        $keywords = $this->app->make(ScriptKeywordRegistry::class);

        $this->assertSame($domain->name, $objects->get('example')->owner);
        $this->assertFalse($objects->isAvailable($objects->get('example')));
        $this->assertFalse($keywords->isAvailable($keywords->get('NOTE')));
        $this->assertThrows(
            fn () => $objects->make('example', $this->context('selected')),
            ScriptDefinitionRefused::class,
        );
        $this->assertThrows(
            fn () => $objects->registerOwned('Core', ExampleScriptObject::class),
            ScriptDefinitionRefused::class,
        );
    }

    public function test_each_evaluation_constructs_a_fresh_object_with_its_context(): void
    {
        $objects = $this->app->make(ScriptObjectRegistry::class);
        $objects->register(ExampleScriptObject::class);
        $first = $objects->make('example', $this->context('selected'));
        $second = $objects->make('example', $this->context('opened'));

        $this->assertInstanceOf(ExampleScriptObject::class, $first);
        $this->assertInstanceOf(ExampleScriptObject::class, $second);
        $this->assertNotSame($first, $second);
        $this->assertTrue($first->isSelected);
        $this->assertFalse($second->isSelected);
    }

    private function context(string $trigger): ScriptContext
    {
        return new ScriptContext(
            ActorReference::forUser('owner'),
            WorkReference::free('ask'),
            new ProfileRevisionReference(ProfileKey::fromString('draft-test'), 1),
            $trigger,
            new WorkspaceReadReference('workspace-read'),
        );
    }
}
