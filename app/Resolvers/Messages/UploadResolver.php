<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Models\Upload;
use App\Support\Resolver\ModelResolver;

/**
 * The Upload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Upload>
 */
class UploadResolver extends ModelResolver
{
    /**
     * @return class-string<Upload>
     */
    public static function modelClass(): string
    {
        return Upload::class;
    }
}
