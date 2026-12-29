<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\Dto\ImageDefinition;
use App\Engine\Sessions\Dto\SourceImage;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives the images agents run on, each built once and then reused by its key.
 */
#[Scoped]
#[Bind(Sessions\DriverImageResolver::class)]
interface DriverImageResolver
{
    /**
     * The provider's agent image.
     *
     * @param  AccountProvider  $provider
     * @param  Option<Closure(string...): void>  $receive  takes what the build printed; ends the build when it throws
     * @return SourceImage
     */
    public function providerImage(AccountProvider $provider, Option $receive = new None()): SourceImage;

    /**
     * The provider's agent image when Docker holds it already; none when it would have to be built first.
     *
     * @param  AccountProvider  $provider
     * @return Option<SourceImage>
     */
    public function existingProviderImage(AccountProvider $provider): Option;

    /**
     * The image of the definition, built before the deadline when there is none yet.
     *
     * @param  ImageDefinition  $definition
     * @param  CarbonImmutable  $deadline
     * @param  Closure(): void  $prepare  puts the build's files into its folder, when it is built
     * @param  Closure(string...): void  $receive  takes what the build printed; ends the build when it throws
     * @return SourceImage
     *
     * @throws ImageBuildFailed
     * @throws DriverImagePreparing
     */
    public function obtain(
        ImageDefinition $definition,
        CarbonImmutable $deadline,
        Closure $prepare,
        Closure $receive,
    ): SourceImage;

    /**
     * What Docker reports of the image; none when Docker holds no image of that reference.
     *
     * @param  string  $reference
     * @return Option<ImageInspection>
     */
    public function inspect(string $reference): Option;
}
