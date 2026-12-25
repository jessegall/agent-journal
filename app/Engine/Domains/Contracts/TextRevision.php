<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\DomainModel;
use Illuminate\Support\Carbon;

/**
 * One saved version of a written text, with who wrote it and when.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property Carbon $created_at
 * @property Carbon $updated_at when somebody wrote in it last
 *
 * @phpstan-require-extends ChildModel
 */
interface TextRevision
{
    /**
     * Keeps the text as it is now in this version.
     */
    public function keepTextOf(DomainModel&WrittenText $text): void;

    /**
     * The title as it was written then.
     */
    public function writtenTitle(): string;

    /**
     * The body as it was written then; blank when it had none.
     */
    public function writtenBody(): string;
}
