<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use Exception;
use Illuminate\Database\Eloquent\Model;

/**
 * A scope that names the refusal for finding no record, such as ProfileMissing for a profile key: one() throws it in
 * place of the subject's own missing-record refusal.
 *
 * @template M of Model
 *
 * @extends RecordScope<M>
 */
interface RefusingScope extends RecordScope
{
    /**
     * The failure a read of one record throws when the scope holds none.
     */
    public function missing(): Exception;
}
