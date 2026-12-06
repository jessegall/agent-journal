<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Attribute;
use PhpOption\Option;

/**
 * Says how a resolver parameter reads: by which value of the command, such as sessionId or request.sessionId, and
 * as what, one record unless it names an option, a collection or a page. Given only a delegate, it names no id.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Bind
{
    public const string ONE = OneResolver::class;

    public const string OPTIONAL = OptionResolver::class;

    public const string COLLECTION = CollectionResolver::class;

    public const string PAGINATOR = PaginatorResolver::class;

    private const string COMMAND = 'command';

    private const array DELEGATES = [self::ONE, self::OPTIONAL, self::COLLECTION, self::PAGINATOR];

    /**
     * The path of the command's value, empty when the parameter is bound to no id.
     */
    public string $path;

    /**
     * @var class-string<ModelResolverDelegate<mixed>>
     */
    public string $delegate;

    /**
     * @param  string  $bound  the path of the command's value, or one of the delegate constants alone
     * @param  class-string<ModelResolverDelegate<mixed>>  $delegate
     */
    public function __construct(string $bound = self::ONE, string $delegate = self::ONE)
    {
        $isDelegate = in_array($bound, self::DELEGATES, true);

        $this->path = $isDelegate ? '' : $bound;
        $this->delegate = $isDelegate ? $bound : $delegate;
    }

    /**
     * The scope on the id the bind names, none when it names no id.
     *
     * @return Option<IdScope>
     */
    public function scope(): Option
    {
        if ($this->path === '') {
            return Option::fromValue(null);
        }

        return Option::fromValue(new IdScope(new EntryValue(self::COMMAND.'.'.$this->path)));
    }
}
