<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;

/**
 * A request an agent prepared, as it is shown to the owner of the integration and sent once it is allowed.
 */
final class CreateIntegrationChangeData extends CommandData
{
    /**
     * @param  string  $title
     * @param  string  $action  the name of the action in its version
     * @param  PreparedRequestData  $request
     * @param  Option<string>  $inboxId  the chat the agent works in
     */
    public function __construct(
        public readonly string $title,
        public readonly string $action,
        public readonly PreparedRequestData $request,
        public readonly Option $inboxId,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string  $action
     * @param  PreparedRequestData  $request
     * @param  string|Option<string>|null  $inboxId
     * @return static
     */
    public static function new(
        string $title,
        string $action,
        PreparedRequestData $request,
        string|Option|null $inboxId = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
