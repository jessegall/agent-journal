<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos\Images;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;
use App\Deprecated\Shell\Dtos\Images\LockedPackage;

/**
 * A composer.lock or package-lock.json, the packages it pins: composer lists them under packages and packages-dev,
 * npm keys them by their node_modules path under packages.
 *
 * @deprecated
 */
final class LockFile extends Dto
{
    /**
     * @param  array<array-key, LockedPackage>  $packages
     * @param  list<LockedPackage>  $developmentPackages
     */
    public function __construct(
        #[DataCollectionOf(LockedPackage::class)]
        public readonly array $packages = [],
        #[DataCollectionOf(LockedPackage::class), MapInputName('packages-dev')]
        public readonly array $developmentPackages = [],
    ) {}
}
