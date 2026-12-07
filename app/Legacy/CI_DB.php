<?php

namespace App\Legacy;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\ResultInterface;
use ReflectionProperty;

class CI_DB_result
{
    public function __construct(private ResultInterface $result)
    {
    }

    public function result_array(): array
    {
        return $this->result->getResultArray();
    }

    public function row_array($n = 0)
    {
        return $this->result->getRowArray((int) $n);
    }

    public function result($type = 'object'): array
    {
        return $this->result->getResult($type);
    }

    public function row($n = 0, $type = 'object')
    {
        if ($this->result->getNumRows() === 0) {
            return null;
        }

        return $this->result->getRow((int) $n, (string) $type);
    }

    public function num_rows(): int
    {
        return $this->result->getNumRows();
    }

    public function free_result(): void
    {
        $this->result->freeResult();
    }
}

class CI_DB
{
    private BaseConnection $conn;
    private ?BaseBuilder $builder = null;

    public function __construct(BaseConnection $conn)
    {
        $this->conn = $conn;
    }

    public static function connect(string $group = 'default'): self
    {
        return new self(\Config\Database::connect($group));
    }

    public function query($sql, $binds = false)
    {
        $bound = ($binds === false || $binds === null) ? null : $binds;
        $result = $this->conn->query((string) $sql, $bound);
        if ($result instanceof ResultInterface) {
            return new CI_DB_result($result);
        }

        return $result;
    }

    public function get($table = '', $limit = null, $offset = null)
    {
        if (is_int($table)) {
            $offset = $limit;
            $limit = $table;
            $table = '';
        }
        if (is_string($table) && $table !== '') {
            $this->builder()->from($table);
        }

        $result = $this->builder()->get(
            $limit === null || $limit === '' ? null : (int) $limit,
            $offset === null || $offset === '' ? 0 : (int) $offset
        );
        $this->finish();
        if ($result === false || $result === true) {
            return $result;
        }

        return new CI_DB_result($result);
    }

    public function get_where($table, $where = null, $limit = null, $offset = null)
    {
        if (is_array($where)) {
            $this->where($where);
        }

        return $this->get($table, $limit, $offset);
    }

    public function count_all_results($table = '', $reset = true)
    {
        if (is_bool($table)) {
            $reset = $table;
            $table = '';
        }
        if (is_string($table) && $table !== '') {
            $this->builder()->from($table);
        }

        $count = $this->builder()->countAllResults((bool) $reset);
        if ($reset) {
            $this->finish();
        }

        return $count;
    }

    public function count_all($table = ''): int
    {
        return (int) $this->conn->table((string) $table)->countAll();
    }

    public function insert($table = '', $set = null, $escape = null)
    {
        if (is_array($table)) {
            $escape = $set;
            $set = $table;
            $table = '';
        }
        if (is_string($table) && $table !== '') {
            $this->builder()->from($table);
        }

        $ok = $this->builder()->insert($set, is_bool($escape) ? $escape : null);
        $this->finish();

        return $ok;
    }

    public function insert_batch($table, $set = null, $escape = null, $batch_size = 100)
    {
        if (is_array($table)) {
            $batch_size = $escape ?? 100;
            $escape = $set;
            $set = $table;
            $table = '';
        }
        if (is_string($table) && $table !== '') {
            $this->builder()->from($table);
        }

        $result = $this->builder()->insertBatch($set, is_bool($escape) ? $escape : null, (int) $batch_size);
        $this->finish();

        return $result;
    }

    public function update($table = '', $set = null, $where = null, $limit = null)
    {
        if (is_array($table)) {
            $limit = $where;
            $where = $set;
            $set = $table;
            $table = '';
        }
        if (is_string($table) && $table !== '') {
            $this->builder()->from($table);
        }

        $ok = $this->builder()->update(
            is_array($set) ? $set : null,
            $where,
            $limit === null ? null : (int) $limit
        );
        $this->finish();

        return $ok;
    }

    public function delete($table = '', $where = '', $limit = null)
    {
        if (is_array($table)) {
            $where = $table;
            $table = '';
        }
        if (is_string($table) && $table !== '') {
            $this->builder()->from($table);
        }

        $ok = $this->builder()->delete($where ?? '', $limit === null ? null : (int) $limit);
        $this->finish();

        return $ok;
    }

    public function insert_id()
    {
        return $this->conn->insertID();
    }

    public function affected_rows(): int
    {
        return $this->conn->affectedRows();
    }

    public function trans_begin($test_mode = false): bool
    {
        return $this->conn->transBegin((bool) $test_mode);
    }

    public function trans_commit(): bool
    {
        return $this->conn->transCommit();
    }

    public function trans_rollback(): bool
    {
        return $this->conn->transRollback();
    }

    public function trans_status(): bool
    {
        return $this->conn->transStatus();
    }

    public function trans_start($test_mode = false): bool
    {
        return $this->conn->transStart((bool) $test_mode);
    }

    public function trans_complete(): bool
    {
        return $this->conn->transComplete();
    }

    public function list_fields($table): array
    {
        return $this->conn->getFieldNames((string) $table);
    }

    public function field_exists($field, $table): bool
    {
        return $this->conn->fieldExists((string) $field, (string) $table);
    }

    public function table_exists($table): bool
    {
        return $this->conn->tableExists((string) $table);
    }

    public function dbprefix($table = ''): string
    {
        return $this->conn->getPrefix().$table;
    }

    public function escape($str)
    {
        return $this->conn->escape($str);
    }

    public function escape_str($str)
    {
        return $this->conn->escapeString($str);
    }

    public function escape_like_str($str)
    {
        return $this->conn->escapeLikeString($str);
    }

    public function last_query(): string
    {
        $query = $this->conn->getLastQuery();

        return $query ? (string) $query : '';
    }

    public function __call(string $method, array $args)
    {
        $map = [
            'select' => 'select',
            'select_max' => 'selectMax',
            'select_min' => 'selectMin',
            'select_avg' => 'selectAvg',
            'select_sum' => 'selectSum',
            'distinct' => 'distinct',
            'from' => 'from',
            'join' => 'join',
            'where' => 'where',
            'or_where' => 'orWhere',
            'where_in' => 'whereIn',
            'or_where_in' => 'orWhereIn',
            'where_not_in' => 'whereNotIn',
            'or_where_not_in' => 'orWhereNotIn',
            'like' => 'like',
            'or_like' => 'orLike',
            'not_like' => 'notLike',
            'or_not_like' => 'orNotLike',
            'group_start' => 'groupStart',
            'or_group_start' => 'orGroupStart',
            'not_group_start' => 'notGroupStart',
            'or_not_group_start' => 'orNotGroupStart',
            'group_end' => 'groupEnd',
            'group_by' => 'groupBy',
            'having' => 'having',
            'or_having' => 'orHaving',
            'order_by' => 'orderBy',
            'limit' => 'limit',
            'set' => 'set',
        ];

        if (! isset($map[$method])) {
            throw new \BadMethodCallException('Unknown query builder method: '.$method);
        }

        if (in_array($method, ['like', 'or_like', 'not_like', 'or_not_like'], true)) {
            if (array_key_exists(1, $args) && $args[1] !== null) {
                $args[1] = (string) $args[1];
            }
            if (array_key_exists(2, $args) && $args[2] !== null) {
                $args[2] = (string) $args[2];
            }
        }

        if ($method === 'order_by') {
            $args[1] = (string) ($args[1] ?? '');
        }

        if ($method === 'limit') {
            $args[0] = ($args[0] ?? null) === null || $args[0] === '' ? null : (int) $args[0];
            if (array_key_exists(1, $args) && $args[1] !== null) {
                $args[1] = (int) $args[1];
            }
        }

        if (in_array($method, ['where_in', 'or_where_in', 'where_not_in', 'or_where_not_in'], true)) {
            if (array_key_exists(0, $args) && $args[0] !== null) {
                $args[0] = (string) $args[0];
            }
            if (array_key_exists(1, $args) && $args[1] !== null && ! is_array($args[1])) {
                $args[1] = [$args[1]];
            }
        }

        $this->builder()->{$map[$method]}(...$args);

        return $this;
    }

    private function builder(): BaseBuilder
    {
        if ($this->builder === null) {
            $this->builder = $this->conn->table('ci_legacy');
            $this->clearFrom();
        }

        return $this->builder;
    }

    private function finish(): void
    {
        if ($this->builder === null) {
            return;
        }

        $this->builder->resetQuery();
        $this->clearFrom();
    }

    private function clearFrom(): void
    {
        if ($this->builder === null) {
            return;
        }

        $property = new ReflectionProperty($this->builder, 'QBFrom');
        $property->setValue($this->builder, []);
    }
}
