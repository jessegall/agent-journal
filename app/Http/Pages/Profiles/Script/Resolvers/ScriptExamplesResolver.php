<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Resolver;
use App\Scripts\ScriptExampleLibrary;
use Spatie\LaravelData\Lazy;

/**
 * @extends Resolver<Lazy>
 */
final class ScriptExamplesResolver extends Resolver
{
    public function __construct(private readonly ScriptExampleLibrary $examples) {}

    public function resolve(): Lazy
    {
        return Lazy::inertiaDeferred($this->examples->all(...));
    }
}
