<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Notifications\Exceptions\NotificationCursorInvalid;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A fixture loader that fails the way its input's bookcase id names: a refusal, a missing row, a missing
 * page, a refused field, or a fault.
 */
final readonly class RefusingLoader
{
    public function __invoke(BookcaseItemsInput $input): BookcaseItemsData
    {
        throw match ($input->bookcaseId) {
            'refused' => BookcaseRefused::because('refused'),
            'no-row' => new ModelNotFoundException(),
            'no-page' => new NotFoundHttpException(),
            'bad-cursor' => NotificationCursorInvalid::create(),
            default => new RuntimeException('The bookcase broke.'),
        };
    }
}
