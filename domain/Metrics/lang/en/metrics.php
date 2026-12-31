<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Track values over time and show them in charts.',
    'domain.title' => 'Metrics',

    // ----------[ Chart ]----------

    'chart.time' => 'Time',

    // ----------[ Title ]----------

    'title' => 'Metrics',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Metrics',
    'navigation.words' => 'numbers chart trend',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No metrics yet',
    'empty_notice.text' => 'Metrics appear when agents save values.',

    // ----------[ Filters ]----------

    'filters.all' => 'All',

    // ----------[ Fields ]----------

    'fields.project' => 'Project',

    // ----------[ Project ]----------

    'project.none' => 'No project',

    // ----------[ Landing ]----------

    'landing.count' => '{1} :count metric|[0,*] :count metrics',

    // ----------[ Actions ]----------

    'actions.delete' => 'Delete metric',
    'actions.delete_question' => 'Delete this metric and all its values?',
    'actions.deleted' => 'Metric deleted',
    'actions.delete_number_question' => 'Delete this value?',
    'actions.number_deleted' => 'Value deleted',

    // ----------[ Frontend ]----------

    'frontend.record.numbers' => 'Values',
    'frontend.record.empty' => 'No data yet',
    'frontend.record.value' => 'Value',
    'frontend.record.correct' => 'Edit :value',
    'frontend.record.was' => 'Previously :value · :by · :when',
    'frontend.record.save' => 'Save',
    'frontend.record.cancel' => 'Cancel',
    'frontend.record.not_saved' => 'Couldn’t save. Check the value and try again.',
    'frontend.record.newer' => 'Newer',
    'frontend.record.older' => 'Older',
    'frontend.record.page' => 'Page :page of :pages',
    'frontend.record.back' => 'Metrics',

    // ----------[ Project Records ]----------

    'project_records.question' => '{1} Move metric to|[2,*] Move :count metrics to',

    // ----------[ Refused ]----------

    'refused.bad_value' => 'Send a number, up to 15 digits and 6 decimals.',
    'refused.project_in_use' => '{1} This project still has a metric. Only a user can delete it, and chooses where the metric goes.|[2,*] This project still has :count metrics. Only a user can delete it, and chooses where they go.',

    // ----------[ Settings ]----------

    'settings.automatic_points_kept.description' => 'Older ones are deleted, except values entered by a user or an agent.',
    'settings.automatic_points_kept.label' => 'Automatic values kept',
    'settings.automatic_points_kept.unit' => 'values',

    // ----------[ Mcp ]----------

    'mcp.tools.delete.description' => 'Deletes one number of a metric for good, with its changes. The metric stays.',
    'mcp.tools.delete.done' => 'Deleted a number',
    'mcp.tools.delete.metric.description' => 'The name, or the reference metric:….',
    'mcp.tools.delete.point.description' => 'The point, as metrics_read gives it.',
    'mcp.tools.delete.project.description' => 'The project of the name; leave it out for the one you work in.',
    'mcp.tools.delete.version.description' => 'The version of the point as you read it.',
    'mcp.tools.delete.question' => 'Delete :value of :name at :at? It cannot be undone.',
    'mcp.tools.read.cursor.description' => 'The next of the page before, with the same other arguments.',
    'mcp.tools.read.description' => 'Reads the numbers kept under a metric, newest first, or their sum, mean or latest: {"metric":"Visitors"}. Paste the chart it returns into your answer to draw it.',
    'mcp.tools.read.done' => 'Read a metric',
    'mcp.tools.read.from.description' => 'Only numbers at or after this date and time with offset.',
    'mcp.tools.read.labels.description' => 'Only numbers with each of these labels, such as {"variant":"plain"}.',
    'mcp.tools.read.limit.description' => 'How many numbers, 20 when left out and 100 at most.',
    'mcp.tools.read.metric.description' => 'The name, such as Visitors, or the reference metric:….',
    'mcp.tools.read.project.description' => 'The project of the name; leave it out for the one you work in.',
    'mcp.tools.read.show.description' => 'points (the numbers, when left out), last, sum or mean.',
    'mcp.tools.read.split.description' => 'A label whose values each get a line of the chart, such as variant.',
    'mcp.tools.read.until.description' => 'Only numbers before this date and time with offset.',
    'mcp.tools.read.x.description' => 'A label to draw the chart along, such as update; the time when left out.',
    'mcp.tools.store.at.description' => 'Date and time with offset, such as 2026-12-01T09:00:00+01:00. Leave it out for now.',
    'mcp.tools.store.description' => 'Saves a number under a name, so it can be read and charted later: {"metric":"Visitors","value":98}. The name is made at its first number. Send many as points.',
    'mcp.tools.store.done' => 'Saved numbers',
    'mcp.tools.store.is_new.description' => 'True when a name close to another, such as Visitor count beside Visitors, is meant as another measure.',
    'mcp.tools.store.labels.description' => 'What tells numbers apart, up to 8, such as {"update":46,"variant":"plain"}.',
    'mcp.tools.store.metric.description' => 'The name, such as Visitors, or the reference metric:… that a call returned.',
    'mcp.tools.store.replace.description' => 'The point to correct, with version and value. It keeps what was left out.',
    'mcp.tools.store.version.description' => 'With replace: the version of the point as you read it.',
    'mcp.tools.store.points.description' => 'Up to 100 numbers saved at once, all or none, in place of value: [{"value":98,"labels":{"update":44}}].',
    'mcp.tools.store.project.description' => 'The id of the project of the name, or none. Leave it out for the project you work in.',
    'mcp.tools.store.unit.description' => 'What the numbers count, such as ms or orders; set by the first call.',
    'mcp.tools.store.value.description' => 'The number.',
];
