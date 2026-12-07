<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Agents\Enums\AccessType;

/** A policy that declares its accesses for the script editor. */
interface ScriptEditorPolicy extends Policy
{
    /** @return list<AccessType> */
    public static function editorAccesses(): array;
}
