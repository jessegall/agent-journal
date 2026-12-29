<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Trial;

use Illuminate\Database\Connection;

/**
 * Reads what a database holds besides its rows: each object with its definition, by a key that names its type and its
 * place. The passwords of users are left out, as every renewal of one makes it anew.
 */
final readonly class DatabaseShape
{
    /**
     * One row for each object: its type, its name, the table it belongs to and its definition.
     */
    private const string OBJECTS = <<<'SQL'
        select json_agg(found) from (
        with spaces as (
            select oid, nspname from pg_namespace
            where nspname !~ '^pg_' and nspname <> 'information_schema'
        )
        select 'schema' as type, nspname as name, '' as owner_table, '' as definition from spaces
        union all
        select case c.relkind when 'S' then 'sequence' when 'i' then 'index' when 'I' then 'index'
                when 'r' then 'table' when 'p' then 'table' else 'view' end,
            s.nspname || '.' || c.relname,
            case when c.relkind in ('i', 'I') then (
                    select t.relname from pg_index i join pg_class t on t.oid = i.indrelid where i.indexrelid = c.oid)
                else c.relname end,
            c.relkind::text || ' ' || coalesce((
                    select string_agg(a::text, ',' order by a::text) from unnest(c.relacl) as a), '') || ' '
                || case when c.relkind in ('i', 'I') then pg_get_indexdef(c.oid)
                    when c.relkind in ('v', 'm') then pg_get_viewdef(c.oid) else '' end
        from pg_class c join spaces s on s.oid = c.relnamespace where c.relkind <> 't'
        union all
        select 'column', s.nspname || '.' || c.relname || '.' || a.attname, c.relname,
            format_type(a.atttypid, a.atttypmod) || ' ' || a.attnotnull::text || ' '
                || coalesce(pg_get_expr(d.adbin, d.adrelid), '')
        from pg_attribute a join pg_class c on c.oid = a.attrelid join spaces s on s.oid = c.relnamespace
            left join pg_attrdef d on d.adrelid = a.attrelid and d.adnum = a.attnum
        where a.attnum > 0 and not a.attisdropped and c.relkind in ('r', 'p')
        union all
        select case when k.contype = 'f' then 'foreign key' else 'constraint' end,
            s.nspname || '.' || c.relname || '.' || k.conname, c.relname,
            pg_get_constraintdef(k.oid) || coalesce(' -> ' || f.relname, '')
        from pg_constraint k join pg_class c on c.oid = k.conrelid join spaces s on s.oid = c.relnamespace
            left join pg_class f on f.oid = k.confrelid
        union all
        select 'inheritance', s.nspname || '.' || c.relname, c.relname, p.relname
        from pg_inherits i join pg_class c on c.oid = i.inhrelid join pg_class p on p.oid = i.inhparent
            join spaces s on s.oid = c.relnamespace where c.relkind not in ('i', 'I')
        union all
        select 'trigger', s.nspname || '.' || c.relname || '.' || t.tgname, c.relname, pg_get_triggerdef(t.oid)
        from pg_trigger t join pg_class c on c.oid = t.tgrelid join spaces s on s.oid = c.relnamespace
        where not t.tgisinternal
        union all
        select 'rule', schemaname || '.' || tablename || '.' || rulename, tablename, definition
        from pg_rules where schemaname in (select nspname from spaces)
        union all
        select 'function', s.nspname || '.' || p.proname || '(' || pg_get_function_identity_arguments(p.oid) || ')', '',
            coalesce(p.prosrc, '') || ' ' || p.prosecdef::text
        from pg_proc p join spaces s on s.oid = p.pronamespace
        union all
        select 'type', s.nspname || '.' || t.typname, '', t.typtype::text
        from pg_type t join spaces s on s.oid = t.typnamespace
        where t.typtype in ('d', 'e', 'r', 'm')
        union all
        select 'postgres extension', extname, '', extversion from pg_extension
        union all
        select 'event trigger', evtname, '', evtevent from pg_event_trigger
        union all
        select 'foreign server', srvname, '', coalesce(array_to_string(srvoptions, ','), '') from pg_foreign_server
        union all
        select 'publication', pubname, '', puballtables::text from pg_publication
        union all
        -- Whether a user may sign in is left out: the updater shuts the users of the copy out while it is compared.
        select 'database user', rolname, '', concat_ws(' ', rolsuper, rolcreaterole, rolcreatedb,
            rolreplication, rolbypassrls, (select string_agg(m.roleid::text, ',' order by m.roleid)
                from pg_auth_members m where m.member = r.oid))
        from pg_roles r where rolname !~ '^pg_'
        union all
        select 'database setting', coalesce(r.rolname, '') || '.' || coalesce(d.datname, ''), '',
            array_to_string(s.setconfig, ',')
        from pg_db_role_setting s left join pg_roles r on r.oid = s.setrole
            left join pg_database d on d.oid = s.setdatabase
        ) as found
        SQL;

    /**
     * Every object of the database of the connection.
     *
     * @param  Connection  $connection
     * @return array<string, ShapeObject>
     */
    public function of(Connection $connection): array
    {
        $objects = [];

        // One row holds them all: they are no records, and there are more of them than a query may give.
        $found = json_decode((string) $connection->scalar(self::OBJECTS), true, flags: JSON_THROW_ON_ERROR);

        foreach ($found as $row) {
            $object = new ShapeObject($row['type'], $row['name'], $row['owner_table'], $row['definition']);

            $objects[$object->key()] = $object;
        }

        return $objects;
    }
}
