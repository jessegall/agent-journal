<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\ExcessSelection;

use Inertia\OptionalProp;

/**
 * A project dialog with three branches that open one at a time, and the two agent lists an assignment move changes.
 */
final class ProjectDialogPage
{
    public const string COMPONENT = 'FolderOpen';

    /**
     * @param  OptionalProp|list<string>  $exportItems
     * @param  OptionalProp|list<string>  $assignedAgents
     * @param  OptionalProp|list<string>  $otherAgents
     */
    public function __construct(
        public readonly OptionalProp|array $exportItems,
        public readonly OptionalProp|string $githubAccount,
        public readonly OptionalProp|string $latestImport,
        public readonly OptionalProp|array $assignedAgents,
        public readonly OptionalProp|array $otherAgents,
    ) {}
}
