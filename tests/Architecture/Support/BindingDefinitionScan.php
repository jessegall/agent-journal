<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The container bindings a file registers, through an attribute or a provider call.
 *
 * @extends ArchitectureValidator<BindingDefinition>
 */
final readonly class BindingDefinitionScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'binding-definitions-1';
    }

    public function collect(ParsedFile $file): array
    {
        return BindingRuleValidator::definitionsIn($file);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
