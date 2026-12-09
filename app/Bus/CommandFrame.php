<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Middleware\AdmitStack;
use App\Bus\Middleware\AuthorizeCommand;
use App\Bus\Middleware\BindDispatcher;
use App\Bus\Middleware\CheckEntry;
use App\Bus\Middleware\CheckJobGrant;
use App\Bus\Middleware\GuardCommandOrigin;
use App\Bus\Middleware\GuardCommandProject;
use App\Bus\Middleware\LinkCreatedRecord;
use App\Bus\Middleware\LogCommand;
use App\Bus\Middleware\RecordReceipt;
use App\Bus\Middleware\RecordRefusalReceipt;
use App\Bus\Middleware\RefuseMissingModel;
use App\Bus\Middleware\RefuseWriteDuringRead;
use App\Bus\Middleware\RunInTransaction;
use App\Bus\Middleware\UnlinkDeletedRecord;
use App\Bus\Middleware\ValidateCommand;
use App\Sharing\Middleware\PinShareReach;

/**
 * The core middleware frame around the module middleware and handler.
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
        CheckEntry::class,
        BindDispatcher::class,
        ValidateCommand::class,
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
        CheckJobGrant::class,
        AuthorizeCommand::class,
        PinShareReach::class,
        RecordReceipt::class,
        LinkCreatedRecord::class,
        UnlinkDeletedRecord::class,
    ];
}
