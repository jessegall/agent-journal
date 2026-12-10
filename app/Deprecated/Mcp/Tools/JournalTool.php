<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Contracts\JobPermissionReader;
use App\Deprecated\Mcp\Exceptions\ToolArgumentUnknown;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\JsonSchema\Types\IntegerType;
use Illuminate\JsonSchema\Types\StringType;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;
use PhpOption\Option;

/**
 * The base of every journal tool: a strict published schema and arguments limited to the fields it declares.
 *
 * @deprecated
 */
abstract class JournalTool extends Tool
{
    /**
     * The argument that names one record by its ULID, which every call must send.
     */
    final protected function recordIdArgument(JsonSchema $schema): StringType
    {
        return $schema->string()->max(26)->required();
    }

    /**
     * An argument that may name one record by its ULID, such as a cursor to read on from.
     */
    final protected function optionalRecordIdArgument(JsonSchema $schema): StringType
    {
        return $schema->string()->max(26);
    }

    /**
     * An argument that holds a whole number from one to the most, such as how many rows to read.
     */
    final protected function wholeNumberArgument(JsonSchema $schema, int $most): IntegerType
    {
        return $schema->integer()->min(1)->max($most);
    }

    /**
     * The argument that names one case of an enum by its value.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    final protected function caseArgument(JsonSchema $schema, string $enum): StringType
    {
        return $schema->string()->enum(array_column($enum::cases(), 'value'));
    }

    /**
     * Whether the server offers the tool to the current agent, as its job allows.
     */
    final public function shouldRegister(JobPermissionReader $permissions): bool
    {
        return $permissions->allows($this);
    }

    /**
     * @return Option<DispatchesCommand>
     */
    final public function writeDeclaration(): Option
    {
        return Reflector::of($this)->attributes(DispatchesCommand::class)->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $tool = parent::toArray();
        $tool['inputSchema']['additionalProperties'] = false;

        return $tool;
    }

    /**
     * @throws ToolArgumentUnknown
     */
    protected function arguments(Request $request): ToolArgumentSet
    {
        return ToolArgumentSet::read($this->name(), $request, array_keys($this->schema(new JsonSchemaTypeFactory())));
    }
}
