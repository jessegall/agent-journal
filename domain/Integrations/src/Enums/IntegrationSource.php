<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an imported service describes its actions with: an OpenAPI spec, or the list of tools of an MCP address.
 */
enum IntegrationSource: string
{
    use ComparesSelf;

    case OpenApi = 'openapi';
    case Mcp = 'mcp';

    /**
     * The source as a user chooses it.
     */
    public function label(): string
    {
        return __("integrations.source.{$this->value}.title");
    }

    /**
     * What can be connected with it.
     */
    public function line(): string
    {
        return __("integrations.source.{$this->value}.card");
    }
}
