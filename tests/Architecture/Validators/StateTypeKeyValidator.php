<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\States\Attributes\StateType;
use PhpParser\Node\Attribute;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The state types a file declares, each as "class<TAB>key<TAB>schema version", so the test can judge that a key starts
 * with the key of its owner and that every type is at schema version 1.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StateTypeKeyValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'state-type-key:1';
    }

    public function paths(): array
    {
        return [base_path('app'), base_path('domain'), base_path('tests/Fixtures/Domains')];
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
}
