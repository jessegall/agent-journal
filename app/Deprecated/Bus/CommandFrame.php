<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\Middleware\AdmitStack;
use App\Deprecated\Bus\Middleware\BindDispatcher;
use App\Deprecated\Bus\Middleware\GuardCommandOrigin;
use App\Deprecated\Bus\Middleware\GuardCommandProject;
use App\Deprecated\Bus\Middleware\LinkCreatedRecord;
use App\Deprecated\Bus\Middleware\LogCommand;
use App\Deprecated\Bus\Middleware\RecordReceipt;
use App\Deprecated\Bus\Middleware\RecordRefusalReceipt;
use App\Deprecated\Bus\Middleware\RefuseMissingModel;
use App\Deprecated\Bus\Middleware\RefuseWriteDuringRead;
use App\Deprecated\Bus\Middleware\RunInTransaction;
use App\Deprecated\Bus\Middleware\UnlinkDeletedRecord;
use App\Deprecated\Sharing\Middleware\PinShareReach;

/**
 * The core middleware frame around the module middleware and handler.
 *
 * @deprecated
 */
final class CommandFrame
{
    /**
     * The Core steps before the module middleware of the BeforeTransaction stage.
     *
     * @var list<class-string<CommandMiddleware>>
     */
    public const array FIRST = [
        LogCommand::class,
        RefuseWriteDuringRead::class,
        BindDispatcher::class,
        AdmitStack::class,
        RecordRefusalReceipt::class,
        RefuseMissingModel::class,
        GuardCommandProject::class,
    ];

    /**
     * The Core step that opens or joins the command's transaction.
     *
     * @var class-string<CommandMiddleware>
     */
    public const string TRANSACTION = RunInTransaction::class;

    /**
     * The Core steps inside the transaction, before the module middleware of the InsideTransaction stage.
     *
     * @var list<class-string<CommandMiddleware>>
     */
    public const array INSIDE = [
        GuardCommandOrigin::class,
        PinShareReach::class,
        RecordReceipt::class,
        LinkCreatedRecord::class,
        UnlinkDeletedRecord::class,
    ];
}
