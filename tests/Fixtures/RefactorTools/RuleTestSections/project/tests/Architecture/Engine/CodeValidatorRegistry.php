<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RuleTestSections\Project\Tests\Architecture\Engine;

/**
 * The registry the tool reads: it lists SampleRule and no other rule.
 */
final class CodeValidatorRegistry
{
    private const array VALIDATORS = [
        SampleRule::class,
    ];

    private const array FACT_SCANS = [
    ];
}
