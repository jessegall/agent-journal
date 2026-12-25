<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A function of PHP that would get the key of a collection as an argument is reported by PHPStan, and no other.
 */
#[TimeLimit(seconds: 120, reason: 'It runs PHPStan on one fixture.')]
final class KeyedCallableRuleTest extends TestCase
{
    /**
     * What the messages of the rule are known by; PHPStan names one of the two itself as well, as it knows its keys.
     */
    private const string RULE = 'journal.keyedCallable';

    public function test_only_a_function_that_gets_the_key_of_a_collection_is_reported(): void
    {
        $root = dirname(__DIR__, 3);
        $configuration = "{$root}/storage/framework/cache/keyed-callables.neon";

        file_put_contents($configuration, <<<NEON
        parameters:
            level: 5
            tmpDir: '{$root}/storage/framework/cache/phpstan-keyed-callables'
            stubFiles:
                - '{$root}/stubs/phpoption/Option.stub'
            paths:
                - '{$root}/tests/Fixtures/PhpStan/KeyedCallables.php'
        services:
            -
                class: Tools\PHPStan\KeyedCallableRule
                tags:
                    - phpstan.rules.rule

        NEON);

        $analysis = new Process([
            PHP_BINARY,
            'vendor/bin/phpstan',
            'analyse',
            '--configuration='.$configuration,
            '--error-format=json',
            '--no-progress',
            '--memory-limit=1G',
        ], $root, timeout: 110);

        $analysis->run();

        $report = json_decode($analysis->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        $messages = array_merge(...array_column(array_values($report['files']), 'messages'));
        $ofRule = array_filter($messages, static fn (array $message): bool => $message['identifier'] === self::RULE);

        $this->assertSame([
            'mb_strtolower(...) gets the key of the collection as its second argument.',
            'is_numeric(...) gets the key of the collection as its second argument.',
        ], array_column($ofRule, 'message'));
    }
}
