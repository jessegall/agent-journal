<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BuildableSetters;

/**
 * A planner that builds plans.
 */
final class Planner
{
    /**
     * A plan of an array literal and a stated list, which the builder takes.
     */
    public function literal(Result $result, bool $isDone): PlanData
    {
        return PlanData::from([
            'title' => __('plans.title'),
            'goal' => 'goal',
            'steps' => ['first'],
            'tags' => $result->stated,
            'room' => 'room',
            'floor' => 'floor',
            'colour' => 'colour',
            'pages' => 'pages',
            'year' => 'year',
            'language' => 'language',
        ]);
    }

    /**
     * A plan of an array with no stated list type, which stays.
     */
    public function unstated(Result $result, bool $isDone): PlanData
    {
        return PlanData::from([
            'title' => 'title',
            'goal' => 'goal',
            'steps' => $result->bare,
            'tags' => [],
            'room' => 'room',
            'floor' => 'floor',
            'colour' => 'colour',
            'pages' => 'pages',
            'year' => 'year',
            'language' => 'language',
        ]);
    }

    /**
     * A plan of a text that holds __() inside another expression, which stays.
     */
    public function wrapped(Result $result, bool $isDone): PlanData
    {
        return PlanData::from([
            'title' => 'title',
            'goal' => $isDone ? __('plans.done') : 'goal',
            'steps' => [],
            'tags' => [],
            'room' => 'room',
            'floor' => 'floor',
            'colour' => 'colour',
            'pages' => 'pages',
            'year' => 'year',
            'language' => 'language',
        ]);
    }
}
