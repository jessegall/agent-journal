<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Resolvers\Support;

use App\Models\Sharing\Share;
use App\Sharing\Exceptions\ShareUnavailable;
use App\Web\Creation\SurfaceContext;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ShareRead
{
    public function forVisit(SurfaceContext $context): Share
    {
        $id = $context->routeKey('share');

        if ($id === null || ! Str::isUlid($id)) {
            throw new NotFoundHttpException();
        }

        return Share::findById(strtolower($id))->getOrThrow(ShareUnavailable::for($id));
    }
}
