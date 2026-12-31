<?php

declare(strict_types=1);

return [
    // ----------[ Already Saved ]----------

    'already_saved' => 'Already saved',

    // ----------[ Partial History ]----------

    'partial_history' => 'Automatic numbers before :from were deleted',

    // ----------[ Read ]----------

    'read' => 'Reading',

    // ----------[ Place ]----------

    'place' => 'Point :number',

    // ----------[ Refused ]----------

    'refused.no_such_name' => 'There is no metric ":name"; find it with search {"type":"metric","words":":name","owner":"all"}.',
    'refused.metric_missing' => 'Send metric, a name such as "Visitors", as in {"metric":"Visitors","value":98}.',
    'refused.bad_name' => 'Send a name of up to 80 letters, digits, spaces and . _ - ( ) %, such as "Visitors".',
    'refused.bad_unit' => 'Send a unit of up to 20 simple characters, such as "ms" or "orders".',
    'refused.value_missing' => 'Send value, a number, or points, a list of up to 100 such as [{"value":98}].',
    'refused.value_and_points' => 'Send either value or points, not both.',
    'refused.bad_points' => 'Send points as a list of 1 to 100 objects such as [{"value":98,"labels":{"update":44}}].',
    'refused.bad_value' => ':place: send value as a number with at most 15 digits and 6 behind the point, such as 98 or 2.5.',
    'refused.bad_at' => ':place: send at as date and time with offset, such as "2026-12-01T09:00:00+01:00", or leave it out.',
    'refused.future_at' => ':place: at lies in the future; send the moment the number was seen, or leave it out.',
    'refused.bad_labels' => ':place: send labels as an object of up to 8, such as {"update":44,"variant":"with starts"}.',
    'refused.bad_label' => ':place: label ":label" holds more than simple words or whole numbers; send such as {"update":44}.',
    'refused.label_twice' => ':place: label ":label" stands twice; send it once.',
    'refused.same_place_in_batch' => ':place has the same at and labels as an earlier point with another value; give them different labels.',
    'refused.place_taken' => ':place: :value already stands there; to correct it send replace:":point", version::version.',
    'refused.unknown_reference' => 'There is no metric :reference; send the name, or find it with search {"type":"metric","words":"…","owner":"all"}.',
    'refused.stale' => 'Point :point reads :value at version :version now; check it and send version::version.',
    'refused.place_occupied' => 'Point :point stands at that at and labels; give other ones, or correct point :point.',
    'refused.no_such_point' => ':name has no point ":point"; read its points with metrics_read and send the point from there.',
    'refused.version_missing' => 'Send version, the number metrics_read gives with the point, such as version:1.',
    'refused.correction_fields' => 'With replace send metric, version and value, and at or labels if they change; leave :fields out.',
    'refused.point_missing' => 'Send point, the point from metrics_read, and its version.',
    'refused.name_taken_there' => 'That project has a metric ":name" too; choose another destination.',
    'refused.bad_period' => 'Send :field as date and time with offset, such as "2026-12-01T00:00:00+01:00".',
    'refused.bad_show' => 'Send show as points, last, sum or mean.',
    'refused.bad_cursor' => 'Call again without cursor, or with the next this same question gave.',
    'refused.cursor_changed' => 'The numbers changed since that page; call again without cursor.',
    'refused.partial' => 'Older automatic numbers were deleted; send from:":from" or later.',
    'refused.unknown_label' => 'No number here has the label ":label"; leave :field out or name a label of the points.',
    'refused.project_with_reference' => 'Leave project out: a reference already says which metric.',
    'refused.unknown_project' => 'There is no project ":project"; send the id from projects_index, or none.',
    'refused.close_name' => 'A metric ":name" already exists; send metric:":name", or isNew:true if you mean another measure.',
    'refused.other_unit' => ':name counts :unit; leave unit out, or start a metric with another name.',
    'refused.no_unit' => ':name has no unit; leave unit out, or start a metric with another name.',
];
