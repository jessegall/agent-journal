<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Models\Support\Contracts\RootModel;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\StaticModelCallScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A child row is made only by its parent: a child model's named constructor, and its new, are called only from the
 * child itself and from its parent's generated relation API. It fails on every other place.
 *
 * @phpstan-import-type StaticModelCall from StaticModelCallScan
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains and reflects each model it meets.')]
final class ChildConstructorsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ChildConstructors';

    /**
     * The folder the relation API generator writes into.
     */
    private const string GENERATED = '/Models/Concerns/Api/';

    private const string FIX = 'Make the child through its parent'."'".'s generated create method, such as '
        .'$session->createSessionTurn($request); a constructor that takes no parent fails '
        .'php tools/refactor relation-traits --apply until it does:';

    public function test_a_child_made_by_hand_is_found_and_one_made_through_its_parent_is_not(): void
    {
        $expected = [
            self::FIXTURES.'/Commands/WriteNoteHandler.php:21 NoteLine::create',
            self::FIXTURES.'/Commands/WriteNoteHandler.php:22 NoteLine::new',
        ];

        $this->assertSame($expected, self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_no_code_makes_a_child_outside_its_parent(): void
    {
        $findings = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($findings, self::FIX."\n".implode("\n", $findings));
    }

    /**
     * Every call that makes a child row outside the child and its parent's generated API, as "path:line Class::method".
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $findings = [];

        foreach (ArchitectureTester::findingsInFolders(StaticModelCallScan::class, $folders) as $path => $calls) {
            foreach ($calls as $call) {
                if (self::makesChildOutsideParent($path, $call)) {
                    $findings[] = self::relativeOf($path).":{$call['line']} ".class_basename($call['class'])."::{$call['method']}";
                }
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * @param  StaticModelCall  $call
     */
    private static function makesChildOutsideParent(string $path, array $call): bool
    {
        $class = $call['class'];
        $isAllowedSite = $call['site'] === $class || str_contains($path, self::GENERATED);

        return ! $isAllowedSite && self::isChild($class) && self::makesRecord($class, $call['method']);
    }

    private static function isChild(string $class): bool
    {
        if (! Reflector::exists($class)) {
            return false;
        }

        $model = Reflector::of($class);

        return $model->isSubclassOf(Model::class) && ! $model->isAbstract() && ! $model->implements(RootModel::class);
    }

    /**
     * Whether the call makes a row of the class: its new, or a static method of its own that makes one.
     */
    private static function makesRecord(string $class, string $method): bool
    {
        if ($method === 'new') {
            return true;
        }

        if (! Reflector::of($class)->hasMethod($method)) {
            return false;
        }

        $reflected = Reflector::of($class)->method($method);
        $isDeclaredInApp = ! str_starts_with($reflected->declaringClass()->name(), 'Illuminate\\');
        $lines = file($reflected->fileName()->getOrElse('')) ?: [];
        $following = array_slice($lines, $reflected->startLine());
        $length = array_find_key($following, self::closesMethod(...)) ?? count($following);
        $body = implode('', array_slice($following, 0, $length));

        return $reflected->isStatic() && $isDeclaredInApp && preg_match('/new (self|static)\b/', $body) === 1;
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }

    /**
     * Whether the line closes a method of the class: its brace alone, four spaces in, as Pint writes it.
     */
    private static function closesMethod(string $line): bool
    {
        return rtrim($line) === '    }';
    }
}
