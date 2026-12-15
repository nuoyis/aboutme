<?php
#PDO数据库(新版-适配PHP8.3)
#By 诺依阁<nuoyis@nuoyis.net>

class yuDB
{
    public $yudb_host = '';       //数据库主机
    public $yudb_user = '';       //数据库登陆名
    public $yudb_password = '';   //数据库登陆密码
    public $yudb_name = '';       //数据库名
    public $database = 'mysql';   //数据库类型（PDO DSN 前缀）
    public $yudb_charset = 'utf8';//数据库字符编码
    public $result = '';          //保留属性，兼容旧代码

    private $yudb = null;         //PDO 连接
    private $lastError = '';

    public function __construct($host = '', $user = '', $password = '', $name = '', $charset = 'utf8')
    {
        if ($host !== '') {
            $this->yudb_host = $host;
        }
        if ($user !== '') {
            $this->yudb_user = $user;
        }
        if ($password !== '') {
            $this->yudb_password = $password;
        }
        if ($name !== '') {
            $this->yudb_name = $name;
        }
        if ($charset !== '') {
            $this->yudb_charset = $charset;
        }
    }

    public function __set(string $name, mixed $value): void
    {
        $this->{$name} = $value;
    }

    public function __get(string $name)
    {
        return $this->{$name} ?? null;
    }

    /**
     * 连接数据库。
     * 成功返回 ['code' => '200', 'Message' => ...]
     * 失败返回 ['code' => '101', 'dberrorcode' => 数字错误码, 'error' => 错误信息]
     */
    public function yudetect()
    {
        $dsn = $this->database . ':host=' . $this->yudb_host . ';dbname=' . $this->yudb_name;
        if ($this->yudb_charset !== '') {
            $dsn .= ';charset=' . $this->yudb_charset;
        }
        try {
            $this->yudb = new PDO($dsn, $this->yudb_user, $this->yudb_password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            $driverCode = isset($e->errorInfo[1]) ? $e->errorInfo[1] : $e->getCode();
            $this->yudb = null;
            return [
                'code'        => '101',
                'dberrorcode' => $driverCode,
                'error'       => $e->getMessage(),
            ];
        }

        return ['code' => '200', 'Message' => '数据库连接成功'];
    }

    /**
     * 执行一条 SQL（支持预处理参数）。
     * 返回 ['errorcode' => '00000'|'HY000', 'error' => ''|'信息', 'data' => 首行|false]
     */
    public function getquery($sql, $params = [])
    {
        if (!$this->yudb instanceof PDO) {
            return ['errorcode' => 'HY000', 'error' => '数据库尚未连接', 'data' => false];
        }
        try {
            $stmt = $this->yudb->prepare($sql);
            $stmt->execute($params);
            $errorcode = $stmt->errorCode();
            $data = false;
            if ($stmt->columnCount() > 0) {
                $data = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            return ['errorcode' => $errorcode, 'error' => '', 'data' => $data];
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            return ['errorcode' => 'HY000', 'error' => $e->getMessage(), 'data' => false];
        }
    }

    /**
     * 查询：SELECT 列 FROM 表 [WHERE ...]
     */
    public function yuquery($tableName, $where = '', $columnName = '*')
    {
        $sql = 'SELECT ' . $columnName . ' FROM ' . $this->quoteIdentifier($tableName);
        if ($where !== '' && $where !== null) {
            $sql .= ' WHERE ' . $where;
        }
        $yudata = $this->getquery($sql);
        if ($yudata['errorcode'] !== '00000') {
            return ['code' => '102', 'error' => $yudata['error']];
        }
        return ['code' => '200', 'data' => $yudata['data']];
    }

    /**
     * 插入：列名加反引号，值全部走预处理，避免保留字与注入问题。
     */
    public function yuinsert($tableName, $column = [])
    {
        if (!is_array($column) || $column === []) {
            return ['code' => '102', 'error' => '没有要插入的字段'];
        }
        $names = [];
        $holders = [];
        $values = [];
        foreach ($column as $key => $value) {
            $names[] = $this->quoteIdentifier($key);
            $holders[] = '?';
            $values[] = $value;
        }
        $sql = 'INSERT INTO ' . $this->quoteIdentifier($tableName)
            . ' (' . implode(',', $names) . ') VALUES (' . implode(',', $holders) . ')';
        $res = $this->getquery($sql, $values);
        if ($res['errorcode'] !== '00000') {
            return ['code' => '102', 'error' => $res['error']];
        }
        return ['code' => '200'];
    }

    public function yudelect($tableName, $where = '')
    {
        $sql = 'DELETE FROM ' . $this->quoteIdentifier($tableName);
        if ($where !== '' && $where !== null) {
            $sql .= ' WHERE ' . $where;
        }
        $res = $this->getquery($sql);
        if ($res['errorcode'] !== '00000') {
            return ['code' => '102', 'error' => $res['error']];
        }
        return ['code' => '200'];
    }

    public function yuupdate($tableName, $column = [], $where = '')
    {
        if (!is_array($column) || $column === []) {
            return ['code' => '102', 'error' => '没有要更新的字段'];
        }
        $sets = [];
        $values = [];
        foreach ($column as $key => $value) {
            $sets[] = $this->quoteIdentifier($key) . '=?';
            $values[] = $value;
        }
        $sql = 'UPDATE ' . $this->quoteIdentifier($tableName) . ' SET ' . implode(',', $sets);
        if ($where !== '' && $where !== null) {
            $sql .= ' WHERE ' . $where;
        }
        $res = $this->getquery($sql, $values);
        if ($res['errorcode'] !== '00000') {
            return ['code' => '102', 'error' => $res['error']];
        }
        return ['code' => '200'];
    }

    /**
     * 转义字符串值（拼 WHERE 时使用），优先用 PDO 自带的 quote。
     */
    public function quote($value)
    {
        if ($this->yudb instanceof PDO) {
            return $this->yudb->quote((string)$value);
        }
        return "'" . str_replace("'", "''", (string)$value) . "'";
    }

    public function quoteIdentifier($name)
    {
        return '`' . str_replace('`', '``', (string)$name) . '`';
    }

    public function tableExists($tableName)
    {
        // SHOW TABLES 不支持预处理占位符，这里用 quote 拼出安全的表名
        $res = $this->getquery('SHOW TABLES LIKE ' . $this->quote($tableName));
        return $res['errorcode'] === '00000' && $res['data'] !== false;
    }

    public function lastError()
    {
        return $this->lastError;
    }
}
