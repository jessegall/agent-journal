<?php

declare(strict_types=1);

namespace Domain\Screenshots\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Screenshots\Dto\Page;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;

/**
 * Where pages to take a screenshot of come from.
 */
interface PageSource
{
    /**
     * The arguments of the tool that name its pages, by their names.
     *
     * @param  JsonSchema  $schema
     * @return array<string, Type>
     */
    public function fields(JsonSchema $schema): array;

    /**
     * The pages the arguments name that the actor may see; empty when they name nothing of this source.
     *
     * @param  Actor  $actor
     * @param  Request  $request
     * @return list<Page>
     */
    public function pagesOf(Actor $actor, Request $request): array;
}
