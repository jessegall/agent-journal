<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages;

use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * A resolver of what a page sends: named on a page object's property with the DataResolver attribute, it resolves that
 * property's value when the page reads it.
 *
 * @template-covariant T
 *
 * @extends AbstractResolver<T>
 *
 * @deprecated
 */
abstract class PageDataResolver extends AbstractResolver {}
