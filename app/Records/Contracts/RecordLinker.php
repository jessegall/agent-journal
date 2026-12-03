<?php

declare(strict_types=1);

namespace App\Records\Contracts;

use App\Bus\Exceptions\CommandTransactionMissing;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Exceptions\UnknownLinkType;
use App\Support\Data\RecordIdentity;

/**
 * Links and unlinks records inside the running bus command: the source must be the actor's to change and each target
 * readable to them. It joins the command's transaction and never opens one.
 */
interface RecordLinker
{
    /**
     * Links a record the caller just published, and may read, to a target they may read; a link that exists is left as
     * it is. The publication itself admitted the source, so it needs no right to change it.
     *
     * @throws CommandTransactionMissing|UnknownLinkType|RecordUnavailable
     */
    public function linkPublished(RecordIdentity $source, RecordIdentity $target): void;

    /**
     * @throws CommandTransactionMissing|UnknownLinkType|RecordUnavailable
     */
    public function link(RecordIdentity $source, RecordIdentity $target): void;

    /**
     * @throws CommandTransactionMissing|UnknownLinkType|RecordUnavailable
     */
    public function unlink(RecordIdentity $source, RecordIdentity $target): void;
}
