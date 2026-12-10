<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Actors\Exceptions\AgentTextUnknown;
use App\Deprecated\Actors\Exceptions\AgentTextValuesMismatch;
use App\Agents\Dtos\AgentText;
use Tests\Deprecated\Support\RegisteredAgentTextList;
use Tests\Deprecated\TestCase;

/**
 * Every text registered for agents, Core's and each domain's, renders once with a value for each of its placeholders,
 * and the renderer refuses an unknown key and a value missing or left over.
 */
final class AgentTextsRenderTest extends TestCase
{
    private const string PLACEHOLDER = '/\{([a-z_]+)\}/';

    private const string UNFILLED = 'This text left a placeholder unfilled: %s';

    public function test_every_registered_text_renders_with_its_placeholders(): void
    {
        $renderer = $this->app->make(AgentTextRenderer::class);
        $rendered = 0;

        foreach (RegisteredAgentTextList::in($this->app) as $key => $line) {
            preg_match_all(self::PLACEHOLDER, $line, $placeholders);
            $values = array_fill_keys(array_unique($placeholders[1]), 'value');

            $render = $renderer->render(AgentText::of($key, $values));
            $this->assertDoesNotMatchRegularExpression(
                self::PLACEHOLDER,
                $render,
                sprintf(self::UNFILLED, $key),
            );
            $rendered++;
        }

        $this->assertGreaterThan(0, $rendered);
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $this->expectException(AgentTextUnknown::class);

        $this->app->make(AgentTextRenderer::class)->render(AgentText::of('core.no_such_text'));
    }

    public function test_a_missing_value_is_refused(): void
    {
        $this->expectException(AgentTextValuesMismatch::class);

        $this->app->make(AgentTextRenderer::class)->render(AgentText::of('tests.said'));
    }

    public function test_a_text_given_as_a_value_is_rendered_inline(): void
    {
        $text = AgentText::of('tests.said', ['text' => AgentText::of('tests.said', ['text' => 'inner'])]);

        $this->assertSame('inner', $this->app->make(AgentTextRenderer::class)->render($text));
    }
}
