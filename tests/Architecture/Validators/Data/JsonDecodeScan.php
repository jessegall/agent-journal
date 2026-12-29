<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Records\Attributes\DecodesAnyJson;
use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Architecture\Validators\Data;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each json_decode of a file and, when its result is handed straight to a static call, the class and method that
 * take it: Data::from(json_decode(...)) reads as ['class' => Data, 'method' => 'from']; 'marked' names the
 * Class::method around it when that method carries #[DecodesAnyJson].
 *
 * @extends CodeValidator<array{line: int, class: string|null, method: string|null, marked: string|null}>
 */
final readonly class JsonDecodeScan extends CodeValidator
{
    /**
     * The only methods allowed #[DecodesAnyJson], each because its JSON has no shape the journal names, such as a
     * stored value of any type, a manifest before its shape is checked, a tool's own JSON line, a driver's own state file or settings, or a page's layout as
     * the page wrote it, a route's JSON answer kept in the request log, a script's literal of any JSON type, or the spec a service
     * publishes about itself.
     */
    private const array ANY_JSON_METHODS = [
        'App\\Drivers\\JsonLine::fromText',
        'Tests\Support\RecordedConnection::write',
        'Tests\Support\RecordedConnection::assertMatchesRecording',
        'Tests\Support\RecordedHookLog::release',
        'Tests\Support\RecordedDriver::entryOf',
        'Tests\Support\RecordedTerminal::decodedBytesOf',
        'Domain\\Integrations\\OpenApi\\SpecificationDocument::jsonOf',
        'Domain\\Scripts\\Language\\Grammar\\Nodes\\LiteralNode::of',
    ];

    /**
     * The methods of a value class that take decoded JSON.
     */
    private const array RECIPIENTS = ['from', 'collect', 'validateAndCreate'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'json-decodes-4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\FuncCall::class) as $call) {
            if (! $call->name instanceof Node\Name || $call->name->toLowerString() !== 'json_decode') {
                continue;
            }

            $argument = $call->getAttribute('parent');
            $receivingCall = $argument instanceof Node\Arg ? $argument->getAttribute('parent') : null;

            $isStatic = $receivingCall instanceof Expr\StaticCall
                && $receivingCall->class instanceof Node\Name
                && $receivingCall->name instanceof Node\Identifier;

            $results[] = [
                'line' => $call->getStartLine(),
                'class' => $isStatic ? self::classOf($receivingCall->class, $call) : null,
                'method' => $isStatic ? $receivingCall->name->toString() : null,
                'marked' => self::markedMethod($call),
            ];
        }

        return $results;
    }

    /**
     * The class a static call names, its enclosing class for self or static.
     */
    private static function classOf(Node\Name $name, Node $call): string
    {
        if (! in_array($name->toLowerString(), ['self', 'static'], true)) {
            return $name->toString();
        }

        $class = DeclaredTypeReader::enclosing($call, Node\Stmt\ClassLike::class);

        return $class?->namespacedName?->toString() ?? $name->toString();
    }

    /**
     * The Class::method holding the call, when that method carries #[DecodesAnyJson].
     */
    private static function markedMethod(Node $node): string|null
    {
        $method = $node->getAttribute('parent');

        while ($method instanceof Node && ! $method instanceof Node\Stmt\ClassMethod) {
            $method = $method->getAttribute('parent');
        }

        if (! $method instanceof Node\Stmt\ClassMethod) {
            return null;
        }

        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === DecodesAnyJson::class) {
                    $class = $method->getAttribute('parent');

                    return ($class instanceof Node\Stmt\ClassLike && $class->namespacedName !== null
                        ? $class->namespacedName->toString() : '').'::'.$method->name->toString();
                }
            }
        }

        return null;
    }

    /**
     * The decodes that hand their JSON to no value class and are not marked as reading any JSON.
     *
     * @param  array<string, list<array{line: int, class: string|null, method: string|null, marked: string|null}>>  $facts
     * @return list<string>
     */
    public static function looseIn(array $facts): array
    {
        $loose = [];

        foreach ($facts as $path => $decodes) {
            $relative = CodeValidatorRegistry::relativePathOf($path);

            // The Files area decodes a file as it reads it, behind the Files contract.
            if ($relative === 'app/Deprecated/Support/Files/FileService.php') {
                continue;
            }

            foreach ($decodes as $decode) {
                $isAllowedAnyJson = in_array($decode['marked'], self::ANY_JSON_METHODS, true);

                if (! $isAllowedAnyJson && ! self::goesIntoData($decode['class'], $decode['method'])) {
                    $loose[] = "{$relative}:{$decode['line']}";
                }
            }
        }

        return $loose;
    }

    /**
     * Whether the decoded JSON is handed straight to a value class.
     */
    private static function goesIntoData(string|null $class = null, string|null $method = null): bool
    {
        return $class !== null
            && in_array($method, self::RECIPIENTS, true)
            && Reflector::factory()->isSubclassOf($class, BaseData::class);
    }

    // ----------[ Tests ]----------

    /**
     * Decoded JSON is read into a Data class, so its shape is written down: every json_decode in app/ and the domains goes
     * straight to a Spatie value class's from(), collect() or validateAndCreate(). The Files area is left out, and only
     * ANY_JSON_METHODS may decode JSON of no fixed shape.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string HOW_TO_FIX = 'These json_decode calls read JSON as a loose array; '
                ."hand the result straight to a Spatie value class's from(); ColumnJsonTest lists them:\n";

            public function test_every_decoded_json_goes_straight_into_a_data_class(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $found = CodeValidatorRegistry::findingsInFolders(JsonDecodeScan::class, $folders);
                $loose = JsonDecodeScan::looseIn($found);

                $this->assertNoResults(
                    $loose,
                    self::HOW_TO_FIX.implode("\n", $loose),
                );
            }
        };
    }
}
