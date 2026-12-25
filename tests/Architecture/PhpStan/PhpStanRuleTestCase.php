<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use PhpParser\Node;
use PHPStan\Rules\Rule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * Runs PHPStan with one rule of the project on one fixture.
 */
abstract class PhpStanRuleTestCase extends TestCase
{
    /**
     * What the rule reports in the fixture; what PHPStan reports itself is left out.
     *
     * @param  class-string<Rule<covariant Node>>  $rule
     * @param  string  $identifier  what the messages of the rule are known by
     * @param  string  $fixture  the name of its file, without the folder and the ending
     * @return list<string>
     */
    protected function messagesOf(string $rule, string $identifier, string $fixture): array
    {
        $root = dirname(__DIR__, 3);
        $configuration = "{$root}/storage/framework/cache/{$fixture}.neon";

        file_put_contents($configuration, <<<NEON
        parameters:
            level: 5
            tmpDir: '{$root}/storage/framework/cache/phpstan-{$fixture}'
            stubFiles:
                - '{$root}/stubs/phpoption/Option.stub'
            paths:
                - '{$root}/tests/Fixtures/PhpStan/{$fixture}.php'
        services:
            -
                class: {$rule}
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
        $ofRule = array_filter($messages, static fn (array $message): bool => $message['identifier'] === $identifier);

        return array_column($ofRule, 'message');
    }
}
