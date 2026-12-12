<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\BindingDefinition;
use Tests\Architecture\Support\BindingRuleValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The container bindings a file registers, through an attribute or a provider call.
 *
 * @extends CodeValidator<BindingDefinition>
 */
final readonly class BindingDefinitionScan extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'binding-definitions-1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        return BindingRuleValidator::definitionsIn($file);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
