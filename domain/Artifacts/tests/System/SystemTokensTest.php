<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\System;

use Domain\Artifacts\System\SystemTokens;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemTokens::class)]
final class SystemTokensTest extends EngineTestCase
{
    public function test_a_colour_that_names_another_one_has_its_value_in_each_theme(): void
    {
        $tokens = SystemTokens::read(json_encode([
            'color' => [
                'themes' => [['id' => 'day'], ['id' => 'night']],
                'tokens' => [
                    [
                        'name' => 'danger',
                        'value' => [
                            'day' => '#bf4f3d',
                            'night' => '#eb6b6b',
                        ],
                    ],
                    [
                        'name' => 'failed',
                        'value' => [
                            'day' => '{danger}',
                            'night' => '{danger}',
                        ],
                    ],
                    [
                        'name' => 'broken',
                        'value' => '{failed}',
                    ],
                    [
                        'name' => 'lost',
                        'value' => '{nothing}',
                    ],
                    [
                        'name' => 'circle',
                        'value' => '{circle}',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR))->get();

        $colours = [];

        foreach ($tokens->colours() as $token) {
            $colours[$token->name] = $token->valueIn('night')->get();
        }

        self::assertSame([
            'danger' => '#eb6b6b',
            'failed' => '#eb6b6b',
            'broken' => '#eb6b6b',
        ], $colours);
    }

    public function test_the_sizes_of_text_come_from_the_styles_or_else_from_the_sizes(): void
    {
        $styled = SystemTokens::read(json_encode([
            'type' => [
                'groups' => [
                    [
                        'family' => 'mono',
                        'styles' => [
                            [
                                'name' => 'code',
                                'fontSize' => '12px',
                                'fontWeight' => 500,
                                'sample' => 'run',
                            ],
                            [
                                'name' => 'odd',
                                'fontSize' => 'calc(1px)',
                            ],
                        ],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR))->get()->textStyles();

        self::assertCount(1, $styled);
        self::assertTrue($styled[0]->isMono);
        self::assertSame(500, $styled[0]->weight);

        $sized = SystemTokens::read(json_encode([
            'textSize' => [
                'tokens' => [
                    [
                        'name' => 'body',
                        'value' => '14px',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR))->get()->textStyles();

        self::assertSame(['body', '14px', 400], [$sized[0]->name, $sized[0]->size, $sized[0]->weight]);
    }
}
