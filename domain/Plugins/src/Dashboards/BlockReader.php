<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBlockType;
use Domain\Plugins\Enums\DashboardValueType;
use Domain\Plugins\Exceptions\DashboardRefused;

/**
 * Reads the blocks of one page of a dashboard. A block of a type the journal does not know stays, without its fields.
 */
final readonly class BlockReader
{
    /**
     * The most blocks of a page, those inside other blocks included.
     */
    private const int BLOCKS_LIMIT = 200;

    /**
     * How deep blocks may stand in each other.
     */
    private const int DEPTH_LIMIT = 4;

    /**
     * The most bytes of what a button gives its tool.
     */
    private const int FIELD_BYTES_LIMIT = 10_000;

    /**
     * The blocks of a page; refused for one of another shape, and for too many of them.
     *
     * @param  mixed  $declared
     * @param  DashboardPosition  $position
     * @return list<array<string, mixed>>
     */
    public function read(mixed $declared, DashboardPosition $position): array
    {
        $blocks = $this->blocksIn($declared, $position, 1);
        $count = self::countOf($blocks);

        if ($count > self::BLOCKS_LIMIT) {
            throw DashboardRefused::tooManyAt($position, $count, self::BLOCKS_LIMIT);
        }

        return $blocks;
    }

    /**
     * The blocks of a list, at this depth.
     *
     * @param  mixed  $declared
     * @param  DashboardPosition  $position
     * @param  int  $depth
     * @return list<array<string, mixed>>
     */
    private function blocksIn(mixed $declared, DashboardPosition $position, int $depth): array
    {
        if (! is_array($declared) || ! array_is_list($declared) || $depth > self::DEPTH_LIMIT) {
            throw DashboardRefused::wrongAt($position);
        }

        $blocks = [];

        foreach ($declared as $number => $block) {
            if (! is_array($block) || ! is_string($block['type'] ?? null)) {
                throw DashboardRefused::wrongAt($position->at($number)->at('type'));
            }

            $blocks[] = $this->blockOf($block, $position->at($number)->inBlock($block['type']), $depth);
        }

        return $blocks;
    }

    /**
     * One block, with the blocks inside it.
     *
     * @param  array<string, mixed>  $block
     * @param  DashboardPosition  $position
     * @param  int  $depth
     * @return array<string, mixed>
     */
    private function blockOf(array $block, DashboardPosition $position, int $depth): array
    {
        $type = Option::fromValue(DashboardBlockType::tryFrom($block['type']))
            ->getOrElse(DashboardBlockType::Unsupported);

        if ($type->is(DashboardBlockType::Unsupported)) {
            return ['type' => $type->value];
        }

        BlockShape::ofType($type)->assertFits($block, $position);

        if ($type->is(DashboardBlockType::Table)) {
            BlockShape::entriesWith($block['columns'], $position->at('columns'))
                ->assertFits($block['rows'], $position->at('rows'));
        }

        if ($type->is(DashboardBlockType::Facts)) {
            self::assertFacts($block['items'], $position->at('items'));
        }

        if ($type->is(DashboardBlockType::Button)) {
            self::assertFields($block, $position->at('fields'));
        }

        if ($type->isOneOf(DashboardBlockType::SideBySide, DashboardBlockType::Card)) {
            $block['blocks'] = $this->blocksIn($block['blocks'], $position->at('blocks'), $depth + 1);
        }

        return $block;
    }

    /**
     * Refuses a fact whose value is not of the type it names.
     *
     * @param  list<array{label: string, value: float|int|string, type?: string}>  $facts
     * @param  DashboardPosition  $position
     */
    private static function assertFacts(array $facts, DashboardPosition $position): void
    {
        foreach ($facts as $number => $fact) {
            foreach (Option::given($fact['type'] ?? null) as $type) {
                BlockField::valueOf(DashboardValueType::from($type))
                    ->assertFits($fact['value'], $position->at($number)->at('value'));
            }
        }
    }

    /**
     * Refuses fields for a tool that are no object, that the tool does not have, or that take too many bytes.
     *
     * @param  array<string, mixed>  $block  of a button
     * @param  DashboardPosition  $position
     */
    private static function assertFields(array $block, DashboardPosition $position): void
    {
        if (! isset($block['fields'])) {
            return;
        }

        $fields = $block['fields'];

        if (! is_array($fields) || strlen((string) json_encode($fields)) > self::FIELD_BYTES_LIMIT) {
            throw DashboardRefused::wrongAt($position);
        }

        foreach (array_diff(array_keys($fields), $position->tools[$block['tool']]) as $name) {
            throw DashboardRefused::wrongAt($position->at($name));
        }
    }

    /**
     * How many blocks there are, with those inside others.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return int
     */
    private static function countOf(array $blocks): int
    {
        $count = count($blocks);

        foreach (array_column($blocks, 'blocks') as $inner) {
            $count += self::countOf($inner);
        }

        return $count;
    }
}
