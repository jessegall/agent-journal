<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Notifications\Exceptions\NotificationCursorInvalid;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A fixture loader that fails the way its input's record id names: a refusal, a missing row, a missing
 * page, a refused field, or a fault.
 */
final readonly class RefusingLoader
{
    public function __invoke(VisibleItemInput $input): VisibleItemListData
    {
        throw match ($input->recordId) {
            'refused' => FixtureReadRefused::because('refused'),
            'no-row' => new ModelNotFoundException(),
            'no-page' => new NotFoundHttpException(),
            'bad-cursor' => NotificationCursorInvalid::create(),
            default => new RuntimeException('The record broke.'),
        };
    }
}
