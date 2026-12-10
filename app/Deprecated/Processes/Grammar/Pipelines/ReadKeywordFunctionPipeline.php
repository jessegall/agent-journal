<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\CommandReader;
use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipes\ParseFunctionBody;
use App\Deprecated\Processes\Grammar\Pipes\SkipKeywordFunctionHeader;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * function name [()] body: a function definition, not supported.
 *
 * @implements PipelineDefinition<UnparsedCommand, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadKeywordFunctionPipeline implements CommandReader, PipelineDefinition
{
    public string $input = UnparsedCommand::class;

    public string $output = NodeRead::class;

    public static function reads(TokenCursor $cursor): bool
    {
        return $cursor->currentLiteral() === 'function' && $cursor->isNext(1, TokenType::Word);
    }

    public function pipes(): array
    {
        return [
            SkipKeywordFunctionHeader::class,
            ParseFunctionBody::class,
        ];
    }
}
