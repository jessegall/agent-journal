<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use App\Engine\Data\JournalData;

/**
 * The models of the Codex the journal ships, the default first, each as CodexAccountProvider::modelListCommand() prints it
 * for the locked release.
 */
final class ShippedModelListData extends JournalData
{
    /**
     * Where the list lies.
     */
    public const string FILE = __DIR__.'/../Codex/models.json';

    /**
     * @param  list<string>  $models
     */
    public function __construct(public readonly array $models) {}
}
