<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Validators\CoreTextValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\TestCase;

/**
 * Rules over the text of every Core file: a desk is never an actor, no interface carries a binding, and Core names
 * no domain; ActorCategoryRuleTest keeps code from choosing by the type of actor. A planted file that breaks a rule is caught.
 */
final class CoreTextRulesTest extends TestCase
{
    public function test_core_keeps_every_rule(): void
    {
        $this->assertNoResults(self::validatorFaults(CoreTextValidator::class, 'app'));
    }

    /**
     * @param  list<int>  $expectedLines
     */
    #[DataProvider('plantedFiles')]
    public function test_each_rule_catches_a_planted_counterexample(
        string $rule,
        string $source,
        array $expectedLines,
    ): void {
        $faults = new CoreTextValidator()->collect(ParsedFile::fromCode('planted.php', $source));
        $expected = array_map(fn (int $line) => "{$line}\t{$rule}", $expectedLines);

        $this->assertSame($expected, $faults);
    }

    /**
     * @return array<string, array{string, string, list<int>}>
     */
    public static function plantedFiles(): array
    {
        return [
            'a service that is an actor' => [
                CoreTextValidator::IMPLEMENTS_ACTOR,
                <<<'TEXT'
                <?php
                final class Desk implements Actor
                {
                }
    
                TEXT,
                [2],
            ],
            'a bound interface' => [
                CoreTextValidator::BINDS_INTERFACE,
                <<<'TEXT'
                <?php
                #[Bind(Seats::class)]
                interface SeatReader {}
    
                TEXT,
                [2],
            ],
            'a domain import' => [
                CoreTextValidator::NAMES_DOMAIN,
                <<<'TEXT'
                <?php
                use Domain\Chat\ChatDomain;
    
                TEXT,
                [2],
            ],
        ];
    }
}
