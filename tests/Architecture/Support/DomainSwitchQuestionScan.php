<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Domains\Contracts\DomainAvailability as DomainAvailabilityContract;
use App\Deprecated\Domains\DomainAvailability;
use PhpParser\Node;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Finds domain code that asks whether a domain is on: only the bus and Core's registries decide what runs, and a
 * domain marks optional use with #[DependsOn] instead of branching on a switch.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class DomainSwitchQuestionScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'domain-switch-check-1';
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->code, 'DomainAvailability')) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::find($file->statements, self::namesAvailability(...)) as $name) {
            $findings[] = "{$file->path}:{$name->getStartLine()} asks whether a domain is on";
        }

        return array_values(array_unique($findings));
    }

    private static function namesAvailability(Node $node): bool
    {
        if (! $node instanceof Name) {
            return false;
        }

        $name = $node->toString();

        return $name === DomainAvailabilityContract::class || $name === DomainAvailability::class;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('no domain code reads whether a domain is on', ['tests/Deprecated/Fixtures/Architecture/OptionalDomains'], ['tests/Deprecated/Fixtures/Architecture/OptionalDomains/Reports/SwitchValidator.php:7 asks whether a domain is on', 'tests/Deprecated/Fixtures/Architecture/OptionalDomains/Reports/SwitchValidator.php:11 asks whether a domain is on']), new FixtureCase('code that reads whether a domain is on is found', ['tests/Deprecated/Fixtures/Architecture/OptionalDomains'], ['tests/Deprecated/Fixtures/Architecture/OptionalDomains/Reports/SwitchValidator.php:7 asks whether a domain is on', 'tests/Deprecated/Fixtures/Architecture/OptionalDomains/Reports/SwitchValidator.php:11 asks whether a domain is on'])];
            }
        };
    }
}
