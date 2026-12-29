-- What the database counted until now, as one line of JSON: all it did, each table, each query, and the records there are.
select json_build_object(
    'totals', (
        select json_build_object(
            'transactions', sum(xact_commit),
            'transactions given up', sum(xact_rollback),
            'rows looked at', sum(tup_returned),
            'rows found by an index', sum(tup_fetched),
            'rows added', sum(tup_inserted),
            'rows changed', sum(tup_updated),
            'rows removed', sum(tup_deleted),
            'pages read from disk', sum(blks_read),
            'pages found in memory', sum(blks_hit),
            'bytes of temporary files', sum(temp_bytes),
            'deadlocks', sum(deadlocks),
            'bytes of the write log', (select wal_bytes::bigint from pg_stat_wal)
        )
        from pg_stat_database
    ),
    'tables', (
        select json_object_agg(relname, json_build_object(
            'rows added', n_tup_ins,
            'rows changed', n_tup_upd,
            'rows removed', n_tup_del,
            'whole tables read', seq_scan,
            'rows read of whole tables', seq_tup_read,
            'lookups by an index', idx_scan
        ))
        from pg_stat_user_tables
    ),
    'records', (
        select json_object_agg(relname, (xpath('/row/records/text()', query_to_xml(
            format('select count(*) as records from %I.%I', schemaname, relname), false, true, ''
        )))[1]::text::bigint)
        from pg_stat_user_tables
    ),
    'queries', (
        select json_agg(json_build_object(
            'text', query,
            'times', calls,
            'rows', rows,
            'pages', shared_blks_hit + shared_blks_read
        ))
        from (
            select query, sum(calls) as calls, sum(rows) as rows, sum(shared_blks_hit) as shared_blks_hit,
                sum(shared_blks_read) as shared_blks_read
            from pg_stat_statements
            where query not like '%/* of the play */%'
            group by query
        ) as sent
    )
) as /* of the play */ counted;
