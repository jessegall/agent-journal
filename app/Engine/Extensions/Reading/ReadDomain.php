<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use PhpParser\Node\Stmt\Class_;

/**
 * One domain of an extension as its files declare it, with the folder of the package it stands in.
 */
final readonly class ReadDomain
{
    /**
     * The folder of a domain that stands at the root of its package.
     */
    public const string PACKAGE_ROOT = '';

    /**
     * @param  string  $class
     * @param  Class_  $declaration
     * @param  string  $folder  PACKAGE_ROOT for a lone domain
     */
    public function __construct(
        public string $class,
        public Class_ $declaration,
        public string $folder,
    ) {}
}
