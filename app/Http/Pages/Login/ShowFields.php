<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Pages\Login\Partials\SignInForm;
use App\Web\Creation\SurfaceContext;
use App\Web\Creation\SurfacePayload;

final class ShowFields
{
    public function finish(SurfaceContext $context): Show
    {
        $form = SignInForm::hydrate(new SurfacePayload($context, ['key' => 'form']));

        return Show::hydrate(new SurfacePayload($context, [
            'key' => 'sign-in',
            'title' => 'Sign in',
            'body' => $form,
        ]));
    }
}
