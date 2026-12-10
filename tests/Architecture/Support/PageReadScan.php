<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\CommandRefusal;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<int> */
final readonly class PageReadScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'page-read-refusal-and-header-1';
    }

    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::findInstanceOf($file->statements, MethodCall::class);

        return array_values(array_map(
            fn (MethodCall $call) => $call->getStartLine(),
            array_filter($calls, self::isHeaderOrRefusalRead(...)),
        ));
    }

    private static function isHeaderOrRefusalRead(MethodCall $call): bool
    {
        if (! $call->name instanceof Identifier || $call->isFirstClassCallable()) {
            return false;
        }

        $key = $call->getArgs()[0]->value ?? null;

        if ($call->name->toString() === 'header' && $key instanceof String_) {
            return strcasecmp($key->value, 'X-Journal-Loader') === 0;
        }

        if (! self::isRefusalKey($key)) {
            return false;
        }

        return in_array($call->name->toString(), ['get', 'put', 'with'], true);
    }

    private static function isRefusalKey(Node|null $key = null): bool
    {
        if ($key instanceof String_) {
            return $key->value === CommandRefusal::CODE_FLASH_KEY;
        }

        return $key instanceof ClassConstFetch
            && $key->class instanceof Name
            && $key->class->toString() === CommandRefusal::class
            && $key->name instanceof Identifier
            && $key->name->toString() === 'CODE_FLASH_KEY';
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
                return [new FixtureCase('session refusals and loader header dispatch are found at their call sites', ['tests/Fixtures/NativeDelivery/Refusal'], [13, 15, 20])];
            }
        };
    }
}
