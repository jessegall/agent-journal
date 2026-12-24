<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Plugins\Commands\GivePluginReview\GivePluginReviewCommand;
use Domain\Plugins\Enums\RemarkWeight;
use Domain\Plugins\Models\PluginReview;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_reviews_give')]
#[UseWords('plugins.mcp.tools.give_review.done')]
#[Description('plugins.mcp.tools.give_review.description')]
#[Policy(PluginReview::class, Authorize::Update)]
final class GivePluginReviewTool extends CommandTool
{
    /**
     * The most remarks one review holds.
     */
    private const int REMARKS_LIMIT = 100;

    protected string $command = GivePluginReviewCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $remark = $schema->object([
            'path' => $schema->string()->description(__('plugins.mcp.tools.give_review.path'))->required(),
            'line' => $schema->integer()->description(__('plugins.mcp.tools.give_review.line'))->required(),
            'text' => $schema->string()->description(__('plugins.mcp.tools.give_review.text'))->required(),
            'weight' => $schema->string()->enum(RemarkWeight::class)
                ->description(__('plugins.mcp.tools.give_review.weight'))
                ->required(),
        ]);

        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.read_check.plugin.description'))
                ->required(),
            'review' => $schema->string()->description(__('plugins.mcp.tools.give_review.review.description'))
                ->required(),
            'summary' => $schema->string()->description(__('plugins.mcp.tools.give_review.summary'))->required(),
            'remarks' => $schema->array()->items($remark)->max(self::REMARKS_LIMIT)
                ->description(__('plugins.mcp.tools.give_review.remarks')),
        ];
    }
}
