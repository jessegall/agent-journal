<?php

declare(strict_types=1);

namespace App\Support\Declarations;

use App\Access\Contracts\VisibilityCheck;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;

/**
 * A checked loader of an installed owner: its full key, such as plans.rows, the browser key its answer comes back
 * under, its reader with the input and answer Data it declares, and the check that guards it, if any.
 */
final readonly class RegisteredLoader
{
    /**
     * @param  class-string  $reader
     * @param  class-string<Data|Dto>  $inputClass
     * @param  class-string<Data|resource>  $outputClass
     * @param  class-string<VisibilityCheck>|null  $visibility  null when only the member gate guards it
     * @param  list<string>  $pageRoutes  the routes of the one page it answers on; none for every page
     */
    private function __construct(
        public DomainClient $owner,
        public string $key,
        public string $replyKey,
        public string $reader,
        public string $inputClass,
        public string $outputClass,
        public string|null $visibility,
        public array $pageRoutes,
    ) {}

    public static function of(DomainClient $owner, Loader $loader): self
    {
        $key = $owner->fullKey('loader', $loader->name);
        $types = $owner->typesOfLoader($key, $loader->reader);

        $replyKey = 'load_'.str_replace(['.', '-'], '_', $key);

        return new self(
            owner: $owner,
            key: $key,
            replyKey: $replyKey,
            reader: $loader->reader,
            inputClass: $types->input,
            outputClass: $types->output,
            visibility: $loader->visibility,
            pageRoutes: $loader->pageRoutes,
        );
    }
}
