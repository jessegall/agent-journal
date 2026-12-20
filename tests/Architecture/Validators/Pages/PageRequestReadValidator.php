<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A page, a layout and a resolver take a named request and never read the route or the input themselves: the request
 * class reads them once, by name. The fault is a read of the route or of input on a property typed with Laravel's
 * plain Request in a page, layout or resolver. A request class reads optional input through ParsesOptionalInput; a
 * filled() guard of its own, also in a trait the requests share, is a fault too. Each finding is "line<TAB>method".
 *
 * @extends CodeValidator<string>
 */
final readonly class PageRequestReadValidator extends CodeValidator
{
    /**
     * The plain request.
     */
    private const string PLAIN_REQUEST = 'Illuminate\\Http\\Request';

    /**
     * The reads.
     */
    private const array READS = [
        'route',
        'query',
        'input',
        'string',
        'str',
        'integer',
        'boolean',
        'float',
        'date',
        'enum',
        'has',
        'filled',
        'get',
        'all',
        'only',
        'except',
        'post',
    ];

    /**
     * The page folders.
     */
    private const string PAGE_FOLDERS = '#/Http/(Pages|Resolvers|Layouts)/#';

    /**
     * The folders of the named requests and the traits they share.
     */
    private const string REQUEST_FOLDERS = '#/Http/Requests/#';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-request-reads:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::REQUEST_FOLDERS, $file->path) === 1) {
            return self::filledGuardsIn($file);
        }

        if (self::regexMatch(self::PAGE_FOLDERS, $file->path) !== 1) {
            return [];
        }

        $plainRequests = self::plainRequestPropertiesOf($file);

        if ($plainRequests === []) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            if (self::isInputRead($call, $plainRequests) && $call->name instanceof Identifier) {
                $findings[] = "{$call->getStartLine()}\t{$call->name->toString()}";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Read the route and the input in a named request on RecordRequest (ParsesOptionalInput for optional values), '
            .'and take that request in the page or resolver.';
    }

    /**
     * The places where a request asks itself whether input was filled.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function filledGuardsIn(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $isOnItself = $call->var instanceof Variable && $call->var->name === 'this';

            if ($isOnItself && $call->name instanceof Identifier && $call->name->toString() === 'filled') {
                $findings[] = "{$call->getStartLine()}\tfilled";
            }
        }

        return $findings;
    }

    /**
     * The names of the properties, promoted or declared, typed with Laravel's plain request.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function plainRequestPropertiesOf(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Param::class) as $parameter) {
            $isPromoted = $parameter->flags !== 0 && $parameter->var instanceof Variable && is_string($parameter->var->name);

            if ($isPromoted && self::isPlainRequest($parameter->type)) {
                $names[] = $parameter->var->name;
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Property::class) as $property) {
            if (self::isPlainRequest($property->type)) {
                $names[] = $property->props[0]->name->toString();
            }
        }

        return $names;
    }

    /**
     * Whether the type is Laravel's plain request.
     */
    private static function isPlainRequest(mixed $type): bool
    {
        return $type instanceof Name && $type->toString() === self::PLAIN_REQUEST;
    }

    /**
     * Whether the call reads the route or input of one of the plain request properties.
     *
     * @param  MethodCall  $call
     * @param  list<string>  $plainRequests
     * @return bool
     */
    private static function isInputRead(MethodCall $call, array $plainRequests): bool
    {
        $isRead = $call->name instanceof Identifier && in_array($call->name->toString(), self::READS, true);
        $target = $call->var;

        $isOnRequest = $target instanceof PropertyFetch
            && $target->name instanceof Identifier
            && in_array($target->name->toString(), $plainRequests, true);

        return $isRead && $isOnRequest;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a resolver that reads the plain request is caught, one on a named request is not', ['tests/Fixtures/PageRequestReads'], [
                        "15\tquery",
                        "17\troute",
                    ]),
                    new FixtureCase('a shared part of requests that guards optional input itself is caught', ['tests/Fixtures/FilledGuards'], [
                        "17\tfilled",
                    ]),
                ];
            }
        };
    }
}
