<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A model other domains look up: its Resource is the record its domain's API gives back.
 *
 * @template-covariant TRecord of ApiRecord
 */
interface ApiRecordProvider
{
    /**
     * The record with the facts that are loaded on the model now.
     *
     * @return TRecord
     */
    public function asResource(): ApiRecord;
}
