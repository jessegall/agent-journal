<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Deprecated\States\Attributes\StateType;
use Illuminate\Support\Str;
use PhpParser\Node\Attribute;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The state types a file declares, each as "class<TAB>key<TAB>schema version", so the test can judge that a key starts
 * with the key of its owner and that every type is at schema version 1.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StateTypeKeyValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'state-type-key:1';
    }

    public function paths(): array
    {
        return [base_path('app'), base_path('domain'), base_path('tests/Deprecated/Fixtures/Domains')];
    }

    public function collect(ParsedFile $file): array
    {
        $attributes = NodeIndex::findInstanceOf($file->statements, Attribute::class);

        if (! array_any($attributes, fn (Attribute $attribute) => $attribute->name->getLast() === 'StateType')) {
            return [];
        }

        $types = [];

        foreach ($file->reflectors() as $reflector) {
            if ($reflector->hasAttribute(StateType::class)) {
                $type = $reflector->attribute(StateType::class);
                $types[] = "{$reflector->name()}\t{$type->key}\t{$type->schemaVersion}";
            }
        }

        return $types;
    }

    public function message(): string
    {
        return 'Start a state type key with the key of its owner and keep every state type at schema version 1.';
    }

    // ----------[ Tests ]----------

    /**
     * A state type key starts with the key of what owns the state: core for a Core state, the domain's own key for a
     * domain's state, so a key never names an area the state no longer lives in.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('every state type key starts with its owner', ['tests/Deprecated/Fixtures/Domains'], ['Tests\Fixtures\Domains\Counting\States\CountFactsState	counting.count_facts	1', 'Tests\Fixtures\Domains\Reviews\States\ReviewState	reviews.reviewing	1', 'Tests\Fixtures\Domains\Tasks\States\OrdinaryTaskWatchState	tasks.ordinary_task_watch	1', 'Tests\Fixtures\Domains\Tasks\States\TaskWatchState	tasks.task_watch	1']), new FixtureCase('every state type is at schema version one', ['tests/Deprecated/Fixtures/Domains'], ['Tests\Fixtures\Domains\Counting\States\CountFactsState	counting.count_facts	1', 'Tests\Fixtures\Domains\Reviews\States\ReviewState	reviews.reviewing	1', 'Tests\Fixtures\Domains\Tasks\States\OrdinaryTaskWatchState	tasks.ordinary_task_watch	1', 'Tests\Fixtures\Domains\Tasks\States\TaskWatchState	tasks.task_watch	1'])];
            }

            private const array FOLDERS = ['app', 'domain', 'tests/Deprecated/Fixtures/Domains'];

            public function test_every_state_type_key_starts_with_its_owner(): void
            {
                $misnamed = [];

                foreach ($this->stateTypes() as [$class, $key]) {
                    $owner = self::ownerKeyOf($class);

                    if (! str_starts_with($key, "{$owner}.")) {
                        $misnamed[] = "{$class} declares {$key}; its key starts with {$owner}.";
                    }
                }

                $this->assertSame([], $misnamed);
            }

            /**
             * Nothing is released yet, so no stored state of an older shape exists to read: every state type is at schema
             * version 1 until version 6 ships.
             */
            public function test_every_state_type_is_at_schema_version_one(): void
            {
                $later = [];

                foreach ($this->stateTypes() as [$class, , $version]) {
                    if ($version !== '1') {
                        $later[] = "{$class} declares schema version {$version}";
                    }
                }

                $this->assertSame([], $later);
            }

            /**
             * The key a class's owner gives its state types: core for App, the domain's name in snake case otherwise.
             */
            private static function ownerKeyOf(string $class): string
            {
                if (str_starts_with($class, 'App\\')) {
                    return 'core';
                }

                $domain = preg_replace('/^(?:Domain|Tests\\\\Fixtures\\\\Domains)\\\\([^\\\\]+)\\\\.*$/', '$1', $class);

                return Str::snake((string) $domain);
            }

            /**
             * Every state type under the folders, each as its class, key and schema version, sorted by class.
             *
             * @return list<array{string, string, string}>
             */
            private function stateTypes(): array
            {
                $types = [];

                foreach (self::validatorFindings(StateTypeKeyValidator::class, self::FOLDERS) as $facts) {
                    foreach ($facts as $fact) {
                        $types[] = explode("\t", $fact, 3);
                    }
                }

                sort($types);

                return $types;
            }
        };
    }
}
