<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Drivers\Hooks\Contracts\HookResponder;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HookReplyScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Only a HookResponder makes a hook answer: every state is one, and so is each step of the answer that gates or
 * replaces what the states answered. Any other class that builds a decision, a message or context line or a hook
 * answer is refused, read from the syntax tree; changing an answer takes the decider itself (HookAnswer::replacedBy).
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class HookRespondersTest extends TestCase
{
    public function test_only_a_hook_responder_makes_a_hook_reply(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->undeclaredIn($folders));
    }

    public function test_a_class_that_makes_a_reply_without_being_a_responder_is_named(): void
    {
        $this->assertSame(
            [
                'tests/Fixtures/HookResponders/UndeclaredResponder.php:17',
            ],
            self::locationsOf($this->undeclaredIn([base_path('tests/Fixtures/HookResponders')])),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function undeclaredIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(HookReplyScan::class, $folders) as $path => $found) {
            foreach ($found as $result) {
                [$line, $class, $what] = explode(' ', $result, 3);

                if (! self::isResponder($class)) {
                    $faults[] = substr($path, strlen(base_path()) + 1).":{$line} {$class} {$what}";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * A class that is a HookResponder, or a trait that only such a class may use.
     */
    private static function isResponder(string $class): bool
    {
        $type = Reflector::find($class);

        if ($type->isDefined() && $type->get()->isTrait()) {
            $comment = $type->get()->documentationComment()->getOrElse('');

            return preg_match('/@phpstan-require-implements\s+HookResponder\b/', $comment) === 1;
        }

        return Reflector::exists($class) && Reflector::of($class)->is(HookResponder::class);
    }
}
