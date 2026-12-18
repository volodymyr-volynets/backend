<?php

/*
 * This file is part of Numbers Framework.
 *
 * (c) Volodymyr Volynets <volodymyr.volynets@gmail.com>
 *
 * This source file is subject to the Apache 2.0 license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Numbers\Backend\Db\PostgreSQL;

use Object\Data\Common;
use Object\Query\Builder;
use Numbers\AI\SDK\Classes\Agent\PreConfigured;
use Numbers\AI\SDK\Model\Settings;

#[\AllowDynamicProperties]
class Base extends \Numbers\Backend\Db\Common\Base implements \Numbers\Backend\Db\Common\Interface2\Base
{
    /**
     * Error overrides
     *
     * @var array
     */
    public $error_overrides = [
        '23503' => 'The record you are trying to delete is used in other areas, please unset it there first.',
        '23505' => 'Duplicate key value violates unique constraint.',
    ];

    /**
     * SQL keyword overrides
     *
     * @var string
     */
    public $sql_keywords_overrides = [
        'like' => 'ILIKE'
    ];

    /**
     * Column overrides
     *
     * @var array
     */
    public $sql_column_overrides = [
        'geometry' => 'ST_AsGeoJSON'
    ];

    /**
     * Backend
     *
     * @var string
     */
    public $backend = 'PostgreSQL';

    /**
     * Connect to database
     *
     * @param array $options
     * @return array
     */
    public function connect(array $options): array
    {
        $result = [
            'version' => null,
            'status' => 0,
            'error' => [],
            'errno' => 0,
            'success' => false
        ];
        // we could pass an array or connection string right a way
        if (is_array($options)) {
            $str = $this->buildConnectionString($options, $options['host']);
        } else {
            $str = $options;
        }
        $is_persistent = $options['persistent'] ?? false;
        if ($is_persistent) {
            $connection = pg_pconnect($str);
        } else {
            $connection = pg_connect($str);
        }
        if ($connection !== false) {
            $this->db_resource = $connection;
            $this->commit_status = 0;
            pg_set_error_verbosity($connection, PGSQL_ERRORS_VERBOSE);
            pg_set_client_encoding($connection, 'UNICODE');
            $result['version'] = pg_version($connection);
            $result['status'] = pg_connection_status($connection) === PGSQL_CONNECTION_OK ? 1 : 0;
            // set settings
            $this->query("SET TIME ZONE '" . \Application::get('php.date.timezone') . "';", null, ['cache' => false]);
            $this->query('SET search_path = "$user",public,extensions;', null, ['cache' => false]);
            // db goes into options for future reuse
            $this->options['connection'] = $options;
            $this->options['connection']['string'] = $str;
            $this->options['connection']['search_path'] = '"$user",public,extensions';
            // success
            $result['success'] = true;
        } else {
            $result['error'][] = 'db::connect() : Could not connect to database server!';
            $result['errno'] = 1;
        }
        return $result;
    }

    /**
     * Build libpq connection string
     *
     * @param array $options
     * @param string $host
     * @param string $extra
     * @return string
     */
    private function buildConnectionString(array $options, string $host, string $extra = ''): string
    {
        return 'host=' . $host . ' port=' . $options['port'] . ' dbname=' . $options['dbname'] . ' user=' . $options['username'] . ' password=' . $options['password'] . ' sslmode=' . ($options['sslmode'] ?? 'prefer') . $extra;
    }

    /**
     * Connection string used by dblink (the database server connecting to itself)
     *
     * Server option "dblink_host":
     *   - not set or "auto": use the IP address of the server as seen on the
     *     current connection (inet_server_addr()), i.e. the private VPC address
     *     when the app runs inside the VPC. Falls back to "host" for socket connections.
     *   - any other value: used as is.
     * Server option "dblink_connect_timeout" (seconds, default 10).
     *
     * @return string
     */
    public function dblinkConnectionString(): string
    {
        if (isset($this->options['connection']['dblink_string'])) {
            return $this->options['connection']['dblink_string'];
        }
        $options = $this->options['connection'];
        // connection was made from a raw string, nothing to rebuild
        if (!isset($options['host'])) {
            return $options['string'];
        }
        $host = $options['dblink_host'] ?? 'auto';
        if ($host === 'auto' || $host === '') {
            $host = $options['host'];
            $detected = @pg_query($this->db_resource, 'SELECT host(inet_server_addr())');
            if ($detected !== false) {
                $ip = pg_fetch_result($detected, 0, 0);
                if (!empty($ip)) {
                    $host = $ip;
                }
            }
        }
        $extra = ' connect_timeout=' . (int) ($options['dblink_connect_timeout'] ?? 60);
        $this->options['connection']['dblink_string'] = $this->buildConnectionString($options, $host, $extra);
        return $this->options['connection']['dblink_string'];
    }

    /**
     * Closes a connection
     *
     * @return array
     */
    public function close()
    {
        // if we do not have connection string we exit
        if (!isset($this->options['connection']['string'])) {
            return ['success' => true, 'error' => []];
        }
        $hash = sha1($this->options['connection']['string']);
        if (!empty($this->db_resource) && empty(self::$closed_connections[$hash])) {
            pg_close($this->db_resource);
            $this->db_resource = null;
            self::$closed_connections[$hash] = true;
        }
        return ['success' => true, 'error' => []];
    }

    /**
     * Handle name
     *
     * @param string $schema
     * @param string $name
     * @return string
     */
    public function handleName(& $schema, & $name, $options = [])
    {
        if (empty($schema)) {
            $schema = 'public';
        }
        if (!empty($options['temporary'])) {
            return $schema . '_' . $name;
        } else {
            return $schema . '.' . $name;
        }
    }

    /**
     * Structure of our fields (type, length and null)
     *
     * @param resource $resource
     * @return array
     */
    public function fieldStructures($resource): array
    {
        $result = [];
        if ($resource) {
            for ($i = 0; $i < pg_num_fields($resource); $i++) {
                $name = pg_field_name($resource, $i);
                $result[$name]['type'] = pg_field_type($resource, $i);
                $result[$name]['null'] = pg_field_is_null($resource, null, $i);
                $result[$name]['length'] = pg_field_size($resource, $i);
            }
        }
        return $result;
    }

    /**
     * This will run SQL query and return structured data
     *
     * @param string $sql
     * @param mixed $key
     * @param array $options
     *	boolean cache
     *	boolean cache_memory
     * @return array
     */
    public function query(string $sql, $key = null, array $options = []): array
    {
        $result = [
            'success' => false,
            'error' => [],
            'errno' => 0,
            'rows' => [],
            'num_rows' => 0,
            'affected_rows' => 0,
            'structure' => [],
            // debug attributes
            'cache' => false,
            'cache_tags' => [],
            'time' => microtime(true),
            'sql' => $sql,
            'key' => $key,
            'backtrace' => null
        ];
        // if query caching is enabled
        $query_id = 'Db_Query_' . trim(sha1($sql . serialize($key)));
        if (!empty($this->options['cache_link']) && \Cache::initialized($this->options['cache_link'])) {
            $cache_id = !empty($options['cache_id']) ? $options['cache_id'] : $query_id;
            // if we cache this query
            if (!empty($options['cache'])) {
                // memory caching
                if (!empty($options['cache_memory']) && isset(\Cache::$memory_storage[$cache_id])) {
                    return \Cache::$memory_storage[$cache_id];
                }
                // regular cache
                $cache_object = new \Cache($this->options['cache_link']);
                $cached_result = $cache_object->get($cache_id, true);
                if ($cached_result !== false) {
                    // if we are debugging
                    if (\Debug::$debug) {
                        \Debug::$data['sql'][] = $cached_result;
                    }
                    return $cached_result;
                }
            }
        } else {
            $options['cache'] = false;
        }
        // check connection
        if ($this->db_resource !== null && pg_connection_status($this->db_resource) === PGSQL_CONNECTION_BAD) {
            pg_connection_reset($this->db_resource);
        }
        // querying
        $resource = pg_query($this->db_resource, $sql);
        if ($resource) {
            $result['status'] = pg_result_status($resource);
        } else {
            $result['status'] = PGSQL_BAD_RESPONSE;
        }
        // single row in key
        $is_single_row = (is_array($key) && count($key) > 0 && $key[0] == '__is_single_row') || (is_string($key) && str_starts_with($key, '__is_single_row'));
        $is_single_column = null;
        if ($is_single_row) {
            if (is_array($key)) {
                $key = implode('.', $key);
            }
            $is_single_column = explode('.', $key)[1] ?? null;
            $key = null;
        }
        if (!$resource || $result['status'] > 4) {
            $last_error = pg_last_error($this->db_resource);
            if (empty($last_error)) {
                $errno = 1;
                $error = 'DB Link ' . $this->db_link . ': ' . 'Unspecified error!';
            } else {
                preg_match("|ERROR:\s(.*?):|i", $last_error, $matches);
                $errno = !empty($matches[1]) ? $matches[1] : 1;
                $error = $last_error;
            }
            $this->errorOverrides($result, $errno, $error);
        } else {
            $result['affected_rows'] = pg_affected_rows($resource);
            $result['num_rows'] = pg_num_rows($resource);
            $result['structure'] = $this->fieldStructures($resource);
            if ($result['num_rows'] > 0) {
                while ($rows = pg_fetch_assoc($resource)) {
                    // transforming pg arrays to php arrays and casting types
                    foreach ($rows as $k => $v) {
                        if ($result['structure'][$k]['type'][0] == '_') {
                            $rows[$k] = $this->pgParseArray($v);
                        } elseif (in_array($result['structure'][$k]['type'], ['int2', 'int4', 'int8'])) {
                            if (!is_null($v)) {
                                $rows[$k] = (int) $v;
                            }
                        } elseif (in_array($result['structure'][$k]['type'], ['real', 'double precision'])) {
                            if (!is_null($v)) {
                                $rows[$k] = (float) $v;
                            }
                        } elseif ($result['structure'][$k]['type'] == 'bytea') {
                            if (isset($v)) {
                                $rows[$k] = pg_unescape_bytea($v);
                            }
                        } elseif ($result['structure'][$k]['type'] == 'jsonb') {
                            // we must get json vallues to PHP format
                            if (is_null($v) || $v === '' || $v === 'null' || $v === '""' || $v === "''") { // but not nulls
                                $rows[$k] = null;
                            } else {
                                $rows[$k] = json_encode(json_decode($v, true));
                            }
                        } elseif ($result['structure'][$k]['type'] == 'vector') {
                            if (is_null($v)) {
                                $rows[$k] = null;
                            } else {
                                $rows[$k] = json_decode($v, false);
                            }
                        }
                    }
                    // plain array
                    if (!empty($options['plain_array'])) {
                        $result['rows'][] = array_values($rows);
                        continue;
                    }
                    // assigning keys
                    if (!empty($key)) {
                        array_key_set_by_key_name($result['rows'], $key, $rows);
                    } else {
                        $result['rows'][] = $rows;
                    }
                }
            }
            pg_free_result($resource);
            $result['success'] = true;
        }
        // time before caching
        $result['time'] = microtime(true) - $result['time'];
        // prepend backtrace in debug mode to know where it was cached
        if (\Debug::$debug) {
            $result['backtrace']  = implode("\n", \Object\Error\Base::debugBacktraceString());
            $result['cache_tags'] = $options['cache_tags'] ?? null;
        }
        // caching if no error
        if (!empty($options['cache']) && empty($result['error'])) {
            $result['cache'] = true;
            //$cache_object->set($cache_id, $result, null, $options['cache_tags'] ?? []);
            // we try cachng in postponed mode
            \Factory::postponedExecution([& $cache_object, 'set'], [$cache_id, $result, null, $options['cache_tags'] ?? []]);
            // memory caching
            if (!empty($options['cache_memory'])) {
                \Cache::$memory_storage[$cache_id] = & $result;
            }
        }
        // log
        $error_message = $result['error'] ? (', error: ' . $result['errno'] . ' ' . implode(', ', $result['error'])) : '';
        \Log::add([
            'type' => 'Db Query',
            'only_channel' => 'default',
            'message' => 'Executing query!',
            'other' => 'Query #: ' . $query_id . $error_message,
            'affected_rows' => $result['affected_rows'],
            'error_rows' => $result['error'] ? 1 : 0,
            'trace' => $result['error'] ? \Object\Error\Base::debugBacktraceString(null, ['skip_params' => true]) : null,
            'operation' => str_assemble_until($sql),
            'duration' => $result['time'],
            'sql' => $sql,
        ]);
        // if we are debugging
        if (\Debug::$debug) {
            \Debug::$data['sql'][] = $result;
        }
        // single row
        if ($is_single_row) {
            $result['rows'] = current($result['rows']);
            if ($is_single_column) {
                $result['rows'] = $result['rows'][$is_single_column] ?? null;
            }
        }
        return $result;
    }

    /**
     * Queries
     *
     * @param string $sqls
     * @param array $options
     * @return array
     */
    public function queries(string $sqls, array $options = []): array
    {
        $result = [
            'success' => false,
            'error' => [],
            'data' => []
        ];
        // check connection
        if (pg_connection_status($this->db_resource) === PGSQL_CONNECTION_BAD) {
            pg_connection_reset($this->db_resource);
        }
        // quering async
        if (pg_send_query($this->db_resource, $sqls)) {
            $index = 1;
            while ($result2 = pg_get_result($this->db_resource)) {
                $result['data'][$index] = pg_fetch_all($result2);
                $index++;
            }
            $result['success'] = true;
        } else {
            $last_error = pg_last_error($this->db_resource);
            if (empty($last_error)) {
                $errno = 1;
                $error = 'DB Link ' . $this->db_link . ': ' . 'Unspecified error!';
            } else {
                preg_match("|ERROR:\s(.*?):|i", $last_error, $matches);
                $errno = !empty($matches[1]) ? $matches[1] : 1;
                $error = $last_error;
            }
            $this->errorOverrides($result, $errno, $error);
        }
        return $result;
    }

    /**
     * Begin transaction
     *
     * @return array
     */
    public function begin()
    {
        if ($this->commit_status == 0) {
            $this->commit_status++;
            $result = $this->query('BEGIN');
            if (!$result['success']) {
                throw new \Exception('Could not start transaction: ' . implode(', ', $result['error']));
            }
            return $result;
        }
        $this->commit_status++;
    }

    /**
     * Commit transaction
     *
     * @return array
     */
    public function commit()
    {
        if ($this->commit_status == 1) {
            $this->commit_status = 0;
            $result = $this->query('COMMIT');
            if (!$result['success']) {
                throw new \Exception('Could not commit transaction: ' . implode(', ', $result['error']));
            }
            return $result;
        }
        $this->commit_status--;
    }

    /**
     * Roll back transaction
     *
     * @return array
     */
    public function rollback()
    {
        $this->commit_status = 0;
        $result = $this->query('ROLLBACK');
        if (!$result['success']) {
            throw new \Exception('Could not rollback transaction: ' . implode(', ', $result['error']));
        }
        return $result;
    }

    /**
     * Escape takes a value and escapes the value for the database in a generic way
     *
     * @param string $value
     * @return string
     */
    public function escape($value)
    {
        return pg_escape_string($this->db_resource, $value);
    }

    /**
     * Escape bytea
     *
     * @param string $value
     * @return string
     */
    public function escapeBytea($value)
    {
        return pg_escape_bytea($this->db_resource, $value . '');
    }

    /**
     * Parsing pg array string into array
     *
     * @param string $arraystring
     * @param boolean $reset
     * @return array
     */
    public function pgParseArray($arraystring, $reset = true)
    {
        static $i = 0;
        if ($reset) {
            $i = 0;
        }
        $matches = [];
        $indexer = 0; // by default sql arrays start at 1
        // handle [0,2]= cases
        if (preg_match('/^\[(?P<index_start>\d+):(?P<index_end>\d+)]=/', substr($arraystring, $i), $matches)) {
            $indexer = (int) $matches['index_start'];
            $i = strpos($arraystring, '{');
        }
        if ($arraystring[$i] != '{') {
            return [];
        }
        $i++;
        $work = [];
        $curr = '';
        $length = strlen($arraystring);
        $count = 0;
        while ($i < $length) {
            switch ($arraystring[$i]) {
                case '{':
                    $sub = $this->pgParseArray($arraystring, false);
                    if (!empty($sub)) {
                        $work[$indexer++] = $sub;
                    }
                    break;
                case '}':
                    $i++;
                    //if ($curr<>'')
                    $work[$indexer++] = $curr;
                    return $work;
                    break;
                case '\\':
                    $i++;
                    $curr .= $arraystring[$i];
                    $i++;
                    break;
                case '"':
                    $openq = $i;
                    do {
                        $closeq = strpos($arraystring, '"', $i + 1);
                        if ($closeq > $openq && $arraystring[$closeq - 1] == '\\') {
                            $i = $closeq + 1;
                        } else {
                            break;
                        }
                    } while (true);
                    if ($closeq <= $openq) {
                        die;
                    }
                    $curr .= substr($arraystring, $openq + 1, $closeq - ($openq + 1));
                    $i = $closeq + 1;
                    break;
                case ',':
                    //if ($curr<>'')
                    $work[$indexer++] = $curr;
                    $curr = '';
                    $i++;
                    break;
                default:
                    $curr .= $arraystring[$i];
                    $i++;
            }
        }
    }

    /**
     * @see db::sequence();
     */
    public function sequence($sequence_name, $type = 'nextval', $tenant = null, $module = null)
    {
        $query = new Builder($this->db_link);
        // extended sequence
        if (isset($tenant) || isset($module)) {
            $tenant = (int) $tenant;
            $module = (int) $module;
            $query->columns([
                'counter' => "{$type}_extended('{$sequence_name}'::character varying, {$tenant}, {$module})"
            ]);
            $query->dblink([
                'counter' => 'bigint'
            ]);
        } else { // regular sequence
            $query->columns([
                'counter' => "{$type}('{$sequence_name}')"
            ]);
        }
        return $query->query();
    }

    /**
     * SQL helper
     *
     * @param string $statement
     * @param array $options
     * @return string
     */
    public function sqlHelper($statement, $options = [])
    {
        $result = '';
        switch ($statement) {
            case 'string_agg':
                $result = 'string_agg(' . $options['expression'] . ', \'' . ($options['delimiter'] ?? ';') . '\')';
                break;
            case 'fetch_databases':
                $result = 'SELECT datname database_name FROM pg_database WHERE datistemplate = false ORDER BY database_name ASC';
                break;
            case 'fetch_schemas':
                $result = 'SELECT nspname schema_name FROM pg_catalog.pg_namespace WHERE nspname NOT IN (\'pg_catalog\', \'information_schema\')';
                break;
            case 'fetch_tables':
                $result = <<<TTT
					SELECT
						schemaname schema_name,
						tablename table_name
					FROM pg_tables a
					WHERE 1=1
						AND schemaname NOT IN ('pg_catalog', 'information_schema')
					ORDER BY schema_name, table_name
TTT;
                break;
            case 'fetch_columns':
                $result = <<<TTT
					SELECT
						b.table_schema schema_name,
						b.table_name table_name,
						a.column_name column_name
					FROM information_schema.columns a
					LEFT JOIN information_schema.tables b ON a.table_schema = b.table_schema AND a.table_name = b.table_name
					LEFT JOIN pg_tables c ON a.table_schema = c.schemaname AND a.table_name = c.tablename
					WHERE 1=1
						AND b.table_schema NOT IN ('pg_catalog', 'information_schema', 'extensions')
						AND b.table_type = 'BASE TABLE'
					ORDER BY b.table_schema, b.table_name, a.ordinal_position
TTT;
                break;
            case 'concat':
                $result = [];
                foreach ($options as $v) {
                    $result[] = $v;
                }
                $result = implode(' || ', $result);
                break;
            case 'random':
                if (empty($options['min'])) {
                    $options['min'] = 1000;
                }
                if (empty($options['max'])) {
                    $options['max'] = 9999;
                }
                $result = "({$options['min']} + RANDOM() * ({$options['max']} - {$options['min']}))::integer";
                break;
            case 'rand':
                $result = 'RANDOM()';
                break;
                // geo functions
            case 'ST_Point':
                $result = "ST_Point({$options['latitude']}, {$options['longitude']})";
                break;
            case 'ST_Contains':
                $result = "ST_Contains({$options['from']}, {$options['to']})";
                break;
            case 'distance_in_meters':
                if (!isset($options['latitude_1'])) {
                    $options['latitude_1'] = 0;
                }
                if (!isset($options['longitude_1'])) {
                    $options['longitude_1'] = 0;
                }
                if (!isset($options['latitude_2'])) {
                    $options['latitude_2'] = 0;
                }
                if (!isset($options['longitude_2'])) {
                    $options['longitude_2'] = 0;
                }
                // use geo extension
                if (\Can::submoduleExists('Numbers.Backend.Db.Extension.PostgreSQL.PostGIS')) {
                    $result = "ST_Distance(ST_Point({$options['latitude_1']}, {$options['longitude_1']}), ST_Point({$options['latitude_2']}, {$options['longitude_2']}), true)";
                } else {
                    $result = "(ACOS(SIN({$options['latitude_1']}) * SIN({$options['latitude_2']}) + COS({$options['latitude_1']}) * COS({$options['latitude_2']}) * COS({$options['longitude_2']} - {$options['longitude_1']})) * 6378.70)";
                }
                break;
            case 'age_in_years':
                $result = 'EXTRACT(YEAR FROM AGE(CURRENT_DATE, ' . $options['column'] . '))';
                break;
            case 'age_in_days':
                $result = 'EXTRACT(DAY FROM (NOW() - ' . $options['column'] . '::timestamp))';
                break;
            case 'age_in_days_float':
                $result = 'extract(epoch FROM (NOW() - ' . $options['column'] . '::timestamp)) / 86400';
                break;
            default:
                throw new \Exception('Statement?');
        }
        return $result;
    }

    /**
     * Cast
     *
     * @param string $column
     * @param string $type
     * @return string
     */
    public function cast(string $column, string $type): string
    {
        return $column . '::' . $type;
    }

    /**
     * Full text filtering
     *
     * @param mixed $fields
     * @param string $str
     * @return string
     */
    public function fullTextSearchQuery($fields, $str)
    {
        $result = [
            'where' => '',
            'orderby' => '',
            'rank' => '',
            'rank_simple' => '',
        ];
        $str = trim($str);
        $str_escaped = $this->escape($str);
        $flag_do_not_escape = false;
        $operator = '&';
        if (!empty($fields)) {
            $sql = '';
            $sql2 = '';
            if (is_array($fields)) {
                $sql = "concat_ws(' ', " . implode(', ', $fields) . ')';
                $temp = [];
                foreach ($fields as $f) {
                    $temp[] = "$f::text ILIKE '%" . $str_escaped . "%'";
                }
                $sql2 = ' OR (' . implode(' OR ', $temp) . ')';
            } else {
                if (strpos($fields, '::tsvector') !== false) {
                    $flag_do_not_escape = true;
                }
                $sql = $fields;
                $sql2 = " OR $fields::text ILIKE '%" . $str_escaped . "%'";
            }
            $str = trim(str_replace(['(', ')'], ' ', $str));
            $escaped = preg_replace('/\s\s+/', ' ', $str);
            if ($escaped == '') {
                $escaped = '*';
            }
            $escaped = str_replace(' ', ":*$operator", $this->escape($escaped)) . ":*";
            if ($flag_do_not_escape) {
                $result['where'] = "($sql @@ to_tsquery('simple', '" . $escaped . "') $sql2)";
                $result['orderby'] = "ts_rank";
                $result['rank'] = "(ts_rank_cd($sql, to_tsquery('simple', '" . $escaped . "'))) ts_rank";
                $result['rank_simple'] = "(ts_rank_cd($sql, to_tsquery('simple', '" . $escaped . "')))";
            } else {
                $result['where'] = "(to_tsvector('simple', $sql) @@ to_tsquery('simple', '" . $escaped . "') $sql2)";
                $result['orderby'] = "ts_rank";
                $result['rank'] = "(ts_rank_cd(to_tsvector($sql), to_tsquery('simple', '" . $escaped . "'))) ts_rank";
                $result['rank_simple'] = "(ts_rank_cd(to_tsvector($sql), to_tsquery('simple', '" . $escaped . "')))";
            }
        }
        return $result;
    }

    /**
     * Embeddings filtering
     *
     * @param mixed $fields
     * @param string $str
     * @param string $type
     * @param mixed $similarity
     * @return string
     */
    public function embeddingsSearchQuery($fields, $str, $type = 'cosine_percent', $similarity = 50)
    {
        $result = [
            'where' => '',
            'orderby' => '',
            'rank' => '',
            'rank_simple' => '',
        ];
        // load default embedding agent
        $ai_settings = Settings::getSingleStatic([
            'where' => [
                'ai_setting_tenant_id' => \Tenant::id(),
            ]
        ]);
        if (empty($ai_settings['ai_setting_embedding_ai_agent_code'])) {
            throw new \Exception('ETL: please set A/I Embedding Agent Code in A/I Settings');
        }
        // call AI Embeddings API
        $agent = new PreConfigured($ai_settings['ai_setting_embedding_ai_agent_code']);
        $response1 = $agent->embeddings($str, [
            'ai_embedding_ai_ragtype_code' => 'SM::SEARCHES',
        ]);
        $where = [];
        $rank = [];
        $orderby = [];
        $ai_embedding_string = $response1['embeddings']['embedding_string'];
        foreach ($fields as $v) {
            $field_only = $v;
            if (strpos($v, '.') !== false) {
                $field_only = explode('.', $v)[1];
            }
            if ($type == 'cosine_percent') {
                $where[] = "((1 - ({$v} <=> '{$ai_embedding_string}')) * 100 >= {$similarity})";
                $rank[] = "(1 - ({$v} <=> '{$ai_embedding_string}')) AS embeddings_rank_{$field_only}";
                $orderby[] = "embeddings_rank_{$field_only}";
            } elseif ($type == 'euclidean_distance') {
                if ($similarity != null) {
                    $where[] = "({$v} <-> '{$ai_embedding_string}') >= {$similarity}";
                }
                $rank[] = "({$v} <-> '{$ai_embedding_string}') AS embeddings_rank_{$field_only}";
                $orderby[] = "embeddings_rank_{$field_only}";
            } else {
                throw new \Exception('EmbeddingsSearchQuery: unknown type: ' . $type);
            }
        }
        if (!empty($where)) {
            $result['where'] = '(' . implode(' OR ', $where) . ')';
        }
        $result['rank'] = $result['rank_simple'] = $rank;
        $result['orderby'] = $orderby;
        return $result;
    }

    /**
     * Create temporary table
     *
     * @param string $table
     * @param array $columns
     * @param array $pk
     * @param array $options
     *		skip_serials
     * @return array
     */
    public function createTempTable($table, $columns, $pk = null, $options = [])
    {
        $ddl_object = new DDL();
        $columns_sql = [];
        $columns = $temp = Common::processDomainsAndTypes($columns);
        foreach ($columns as $k => $v) {
            $temp = $ddl_object->columnSqlType($v);
            // default
            $default = $temp['default'] ?? null;
            if (is_string($default) && $default != 'now()') {
                $default = "'" . $default . "'";
            }
            // we need to cancel serial types
            if (!empty($options['skip_serials']) && strpos($temp['sql_type'], 'serial') !== false) {
                $temp['sql_type'] = str_replace('serial', 'int', $temp['sql_type']);
                $default = 0;
            }
            $columns_sql[] = $k . ' ' . $temp['sql_type'] . ($default !== null ? (' DEFAULT ' . $default) : '') . (!($temp['null'] ?? false) ? ' NOT NULL' : '');
        }
        // pk
        if ($pk) {
            $temp = explode('.', $table);
            $constraint_name = $temp[1] ?? $temp[0];
            $columns_sql[] = "CONSTRAINT {$constraint_name}_pk PRIMARY KEY (" . implode(', ', $pk) . ")";
        }
        $columns_sql = implode(', ', $columns_sql);
        $sql = "CREATE TEMP TABLE {$table} ({$columns_sql})";
        return $this->query($sql);
    }

    /**
     * Copy data directly into db, rows are key=>value pairs
     *
     * @param string $table
     * @param array $rows
     * @return array
     */
    public function copy(string $table, array $rows): array
    {
        $result = [
            'success' => false,
            'error' => []
        ];
        $replaces = ['from' => ["\t", "\n", "\r", "\\"], 'to' => ['	', '\\\\n', '', "\\\\"]];
        foreach ($rows as $k => $v) {
            foreach ($v as $k2 => $v2) {
                if (is_null($v2)) {
                    $rows[$k][$k2] = '\N';
                } else {
                    $rows[$k][$k2] = str_replace($replaces['from'], $replaces['to'], $rows[$k][$k2]);
                }
            }
            $rows[$k] = implode("\t", $rows[$k]);
        }
        if (!pg_copy_from($this->db_resource, $table, $rows, "\t")) {
            $result['error'][] = pg_last_error($this->db_resource);
        } else {
            $result['success'] = true;
        }
        return $result;
    }

    /**
     * Query builder - render
     *
     * @param \Numbers\Backend\Db\Common\Query\Builder $object
     * @return array
     */
    public function queryBuilderRender(\Numbers\Backend\Db\Common\Query\Builder $object): array
    {
        $result = [
            'success' => false,
            'error' => [],
            'sql' => ''
        ];
        $sql = '';
        // comments always first
        if (!empty($object->data['comment'])) {
            $sql .= "/* " . $object->data['comment'] . " */\n";
        }
        switch ($object->data['operator']) {
            case 'update':
                $sql .= "UPDATE ";
                // from
                if (empty($object->data['from'])) {
                    $result['error'][] = 'From?';
                } else {
                    $temp = [];
                    foreach ($object->data['from'] as $k => $v) {
                        // todo - $v can be subquery
                        $temp2 = $v;
                        if (!is_numeric($k)) {
                            $temp2 .= " AS $k";
                        }
                        $temp[] = $temp2;
                    }
                    $sql .= implode(",\n", $temp);
                }
                // set
                if (empty($object->data['set'])) {
                    $result['error'][] = 'Set?';
                } else {
                    $sql .= "\nSET ";
                    $sql .= $this->prepareCondition($object->data['set'], ",\n\t", ['set' => true]);
                }
                $sql2 = 'SELECT ' . implode(', ', $object->data['primary_key']) . ' FROM ' . current($object->data['from']);
                // where
                if (!empty($object->data['where'])) {
                    $where = $object->data['where'];
                    foreach ($where as $k => $v) {
                        if (!isset($v[2])) {
                            continue;
                        }
                        if (strpos($v[2], 'tenant_id') !== false) {
                            $where[$k][2] = str_replace('a.', '', $v[2]);
                        }
                    }
                    $sql2 .= ' WHERE ' . $object->renderWhere($where);
                }
                // orderby
                if (!empty($object->data['orderby'])) {
                    $sql2 .= ' ORDER BY ' . array_key_sort_prepare_keys($object->data['orderby'], true);
                }
                // limit
                if (!empty($object->data['limit'])) {
                    $sql2 .= ' LIMIT ' . $object->data['limit'];
                }
                $sql .= "\nWHERE (" . implode(', ', $object->data['primary_key']) . ") IN (" . $sql2 . ")";
                break;
            case 'insert':
                $sql .= "INSERT INTO ";
                // from
                if (empty($object->data['from'])) {
                    $result['error'][] = 'From?';
                } else {
                    $temp = [];
                    foreach ($object->data['from'] as $k => $v) {
                        $temp[] = $v;
                    }
                    $sql .= implode(",\n", $temp);
                }
                // columns
                if (empty($object->data['columns'])) {
                    $result['error'][] = 'Columns?';
                } else {
                    $sql .= " (\n\t" . $this->prepareExpression($object->data['columns'], ",\n\t") . "\n)\n";
                }
                // values
                if (empty($object->data['values'])) {
                    $result['error'][] = 'Values?';
                } else {
                    if (is_array($object->data['values'])) {
                        $sql .= "VALUES";
                        $temp = [];
                        foreach ($object->data['values'] as $v) {
                            $temp[] = "\n\t(" . $this->prepareValues($v) . ")";
                        }
                        $sql .= implode(",", $temp);
                    } else {
                        // regular sql query
                        $sql .= $object->data['values'];
                    }
                }
                break;
            case 'delete':
                // from
                if (empty($object->data['from'])) {
                    $result['error'][] = 'From?';
                } else {
                    $sql .= "DELETE FROM " . current($object->data['from']);
                    $sql2 = 'SELECT ' . implode(', ', $object->data['primary_key']) . ' FROM ' . current($object->data['from']);
                    // where
                    if (!empty($object->data['where'])) {
                        $where = $object->data['where'];
                        foreach ($where as $k => $v) {
                            if (!isset($v[2])) {
                                continue;
                            }
                            if (strpos($v[2], 'tenant_id') !== false) {
                                $where[$k][2] = str_replace('a.', '', $v[2]);
                            }
                        }
                        $sql2 .= ' WHERE ' . $object->renderWhere($where);
                    }
                    // orderby
                    if (!empty($object->data['orderby'])) {
                        $sql2 .= ' ORDER BY ' . array_key_sort_prepare_keys($object->data['orderby'], true);
                    }
                    // limit
                    if (!empty($object->data['limit'])) {
                        $sql2 .= ' LIMIT ' . $object->data['limit'];
                    }
                    $sql .= "\nWHERE (" . implode(', ', $object->data['primary_key']) . ") IN (" . $sql2 . ")";
                }
                break;
            case 'truncate':
                if (empty($object->data['from'])) {
                    $result['error'][] = 'From?';
                } else {
                    $sql .= "TRUNCATE TABLE " . current($object->data['from']);
                    if ($object->data['cascade']) {
                        $sql .= " CASCADE";
                    }
                }
                break;
            case 'check':
                // where
                if (empty($object->data['where'])) {
                    $result['error'][] = 'Where?';
                } else {
                    $where = str_replace($this->check_constraint_column_prefix, '', $object->renderWhere($object->data['where']));
                    $sql .= '(' . $where . ')';
                }
                break;
            case 'select':
                // create view
                if (!empty($object->data['view'])) {
                    $temporary = !empty($object->data['view']['temporary']) ? 'TEMPORARY' : '';
                    $sql .= "CREATE OR REPLACE {$temporary} VIEW {$object->data['view']['name']} AS\n";
                }
                // temporary table first
                if (!empty($object->data['temporary_table'])) {
                    $sql .= "CREATE TEMP TABLE {$object->data['temporary_table']} AS\n";
                }
                // select with distinct
                $sql .= "SELECT" . (!empty($object->data['distinct']) ? ' DISTINCT ' : '') . "\n";
                // columns
                if (empty($object->data['columns'])) {
                    $sql .= "\t*";
                } else {
                    $temp = [];
                    foreach ($object->data['columns'] as $k => $v) {
                        // todo - $v can be subquery
                        $temp2 = "\t" . $v;
                        if (!is_numeric($k)) {
                            $temp2 .= " AS $k";
                        }
                        $temp[] = $temp2;
                    }
                    $sql .= implode(",\n", $temp);
                }
                // from
                if (!empty($object->data['from'])) {
                    $sql .= "\nFROM ";
                    $temp = [];
                    foreach ($object->data['from'] as $k => $v) {
                        // todo - $v can be subquery
                        $temp2 = $v;
                        if (!is_numeric($k)) {
                            $temp2 .= " AS $k";
                        }
                        $temp[] = $temp2;
                    }
                    $sql .= implode(",\n", $temp);
                }
                // join
                if (!empty($object->data['join'])) {
                    foreach ($object->data['join'] as $k => $v) {
                        $type = $v['type'];
                        if (!empty($type)) {
                            $type .= ' ';
                        }
                        $alias = $v['alias'];
                        if (!empty($alias)) {
                            $alias = ' ' . $alias . ' ';
                        } else {
                            $alias = ' ';
                        }
                        $where = '';
                        if (!empty($v['conditions'])) {
                            $where = $object->renderWhere($v['conditions']);
                        }
                        $sql .= "\n{$type}JOIN {$v['table']}{$alias}{$v['on']}{$where}";
                    }
                }
                // where
                if (!empty($object->data['where'])) {
                    $sql .= "\nWHERE";
                    $sql .= $object->renderWhere($object->data['where']);
                }
                // group by
                if (!empty($object->data['groupby'])) {
                    $sql .= "\nGROUP BY " . implode(",\n\t", $object->data['groupby']);
                }
                // having
                if (!empty($object->data['having'])) {
                    $sql .= "\nHAVING";
                    $sql .= $object->renderWhere($object->data['having']);
                }
                // orderby
                if (!empty($object->data['orderby'])) {
                    $sql .= "\nORDER BY " . array_key_sort_prepare_keys($object->data['orderby'], true);
                }
                // offset
                if (!empty($object->data['offset'])) {
                    $sql .= "\nOFFSET " . $object->data['offset'];
                }
                // limit
                if (!empty($object->data['limit'])) {
                    $sql .= "\nLIMIT " . $object->data['limit'];
                }
                // for update
                if (!empty($object->data['for_update'])) {
                    $sql .= "\nFOR UPDATE";
                }
                // union
                if (!empty($object->data['union'])) {
                    foreach ($object->data['union'] as $k => $v) {
                        $sql .= "\n\n";
                        $sql .= $v['type'];
                        $sql .= "\n\n";
                        $sql .= $v['select'];
                    }
                }
                // dblink
                if (!empty($object->data['dblink_as'])) {
                    $inner_sql = $sql;
                    $dblink_columns = [];
                    foreach ($object->data['dblink_as'] as $k => $v) {
                        $dblink_columns[] = $k . ' ' . $v;
                    }
                    $db_object = new \Db($this->db_link);
                    $sql = 'SELECT * FROM extensions.dblink(\'' . $db_object->object->dblinkConnectionString() . ' options=-csearch_path=' . $db_object->object->options['connection']['search_path'] . '\',';
                    $sql .= '\'' . $db_object->escape($inner_sql) . '\') AS dblink_as_a(' . implode(', ', $dblink_columns) . ');';
                }
                break;
            case 'with_recursive':
                // if we use SQL2 parsing
                if (!empty($object->data['with']['is_sql_string'])) {
                    $sql .= $object->data['with']['sql'];
                    $object2 = clone $object;
                    $object2->data['operator'] = 'select';
                    $temp = $this->queryBuilderRender($object2);
                    $sql .= "\n" . $temp['sql'];
                    break;
                }
                $columns = implode(', ', $object->data['with']['columns']);
                $sql .= "WITH RECURSIVE {$object->data['with']['name']}({$columns}) AS (\n{$object->data['with']['sql']}\n)";
                $object2 = clone $object;
                $object2->data['operator'] = 'select';
                $temp = $this->queryBuilderRender($object2);
                $sql .= "\n" . $temp['sql'];
                break;
            default:
                throw new \Exception('Operator?');
        }
        // final processing
        if (empty($result['error'])) {
            $result['success'] = true;
            $result['sql'] = $sql;
        }
        return $result;
    }

    /**
     * Prepare statement
     *
     * @param string $name
     * @param string $sql
     * @return array
     */
    public function prepare(string $name, string $sql): array
    {
        // we need to fix '?' marks
        $counter = 1;
        while (strpos($sql, '?') !== false) {
            $sql = str_replace_first('?', '$' . $counter, $sql);
            $counter++;
        }
        // call method from base class
        return parent::prepare($name, $sql);
    }
}
