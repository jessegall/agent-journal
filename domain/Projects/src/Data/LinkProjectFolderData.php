<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What the link script reports: the one-time code it was started with, the machine and the folder it ran in, and that
 * folder's git remote, when it has one.
 */
final class LinkProjectFolderData extends CommandData
{
    /**
     * @param  string  $code
     * @param  string  $machine
     * @param  string  $folder
     * @param  Option<string>  $remote  the address of the repository in the folder; none when the folder is no repository
     */
    public function __construct(
        public readonly string $code,
        #[Max(255)]
        public readonly string $machine,
        #[Max(1000)]
        public readonly string $folder,
        #[Max(1000)]
        public readonly Option $remote,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $code
     * @param  string  $machine
     * @param  string  $folder
     * @param  string|Option<string>|null  $remote
     * @return static
     */
    public static function new(string $code, string $machine, string $folder, string|Option|null $remote = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Gives a link without a remote none, as Laravel Data skips the cast of a value that is not there.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        return [
            'remote' => None::create(),
            ...$properties,
        ];
    }
}
