<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\Reflector;
use Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * The record scopes a model accepts; a resolver refuses any other scope before it reads.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ScopedBy
{
    /**
     * @var list<class-string<RecordScope<Model>>>
     */
    public array $scopes;

    /**
     * @param  class-string<RecordScope<Model>>  ...$scopes
     */
    public function __construct(string ...$scopes)
    {
        $this->scopes = array_values($scopes);
    }

    /**
     * Whether the model names this scope among those it accepts.
     *
     * @param  class-string<Model>  $model
     */
    public static function accepts(string $model, string $requested): bool
    {
        foreach (Reflector::of($model)->attributes(self::class) as $declaration) {
            if (in_array($requested, $declaration->scopes, true)) {
                return true;
            }
        }

        return false;
    }
}
