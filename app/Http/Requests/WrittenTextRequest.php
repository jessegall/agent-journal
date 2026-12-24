<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Domains\Contracts\TextRevision;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\RootModel;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one written text, and about one of its versions when the address names one.
 */
abstract class WrittenTextRequest extends RecordRequest
{
    /**
     * The text the address names; not found when it does not exist.
     */
    #[Override]
    abstract public function record(): RootModel&WrittenText;

    /**
     * The version the address names by its number; not found when the text has none of it.
     */
    public function revision(): TextRevision
    {
        return once(fn (): TextRevision => $this->record()
            ->findRevision((int) $this->route('revision'))
            ->getOrThrow(new NotFoundHttpException()));
    }

    /**
     * Whether the address names a version.
     */
    public function namesRevision(): bool
    {
        return $this->route('revision') !== null;
    }
}
