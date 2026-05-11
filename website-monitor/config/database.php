<?php
/**
 * 数据库配置文件
 * 
 * 请根据您的服务器环境修改以下配置
 * PHP 5.6+ 兼容版本
 */

if (!defined('IN_APP')) {
    exit('Access Denied');
}

// 数据库主机地址
define('DB_HOST', 'localhost');

// 数据库端口
define('DB_PORT', '3306');

// 数据库名称
define('DB_NAME', 'website_monitor');

// 数据库用户名
define('DB_USER', 'root');

// 数据库密码
define('DB_PASS', '');

// 数据表前缀
define('DB_PREFIX', '');

// 数据库字符集
define('DB_CHARSET', 'utf8mb4');

// 是否显示SQL调试信息(生产环境建议关闭)
define('DB_DEBUG', false);

// 数据库连接超时时间(秒)
define('DB_TIMEOUT', 5);

/**
 * 获取数据库连接(单例模式)
 * 
 * @return mysqli|false
 */
function &get_database() {
    static $db = null;
    
    if ($db === null) {
        // 使用mysqli_connect(兼容PHP 5.6+)
        $db = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        
        if (!$db) {
            if (DB_DEBUG) {
                die('数据库连接失败: ' . mysqli_connect_error());
            } else {
                die('数据库连接失败,请检查配置文件');
            }
        }
        
        // 设置字符集
        mysqli_set_charset($db, DB_CHARSET);
    }
    
    return $db;
}

/**
 * 执行SQL查询
 * 
 * @param string $sql SQL语句
 * @param bool $return_last_id 是否返回最后插入的ID
 * @return mysqli_result|int|bool
 */
function db_query($sql, $return_last_id = false) {
    $db = get_database();
    
    $result = mysqli_query($db, $sql);
    
    if (!$result) {
        if (DB_DEBUG) {
            error_log('SQL Error: ' . mysqli_error($db) . ' - SQL: ' . $sql);
        }
        return false;
    }
    
    if ($return_last_id) {
        return mysqli_insert_id($db);
    }
    
    return $result;
}

/**
 * 获取单条记录
 * 
 * @param string $sql SQL语句
 * @return array|null
 */
function db_get_one($sql) {
    $result = db_query($sql);
    
    if (!$result) {
        return null;
    }
    
    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);
    
    return $row;
}

/**
 * 获取所有记录
 * 
 * @param string $sql SQL语句
 * @return array
 */
function db_get_all($sql) {
    $result = db_query($sql);
    
    if (!$result) {
        return array();
    }
    
    $rows = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    
    return $rows;
}

/**
 * 插入数据
 * 
 * @param string $table 表名
 * @param array $data 键值对数组
 * @return int|false 成功返回插入ID,失败返回false
 */
function db_insert($table, $data) {
    $fields = array();
    $values = array();
    
    foreach ($data as $key => $value) {
        $fields[] = '`' . $key . '`';
        
        if ($value === null) {
            $values[] = 'NULL';
        } elseif (is_int($value) || is_float($value)) {
            $values[] = $value;
        } else {
            $values[] = "'" . db_escape($value) . "'";
        }
    }
    
    $sql = "INSERT INTO `{$table}` (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
    
    return db_query($sql, true);
}

/**
 * 更新数据
 * 
 * @param string $table 表名
 * @param array $data 键值对数组
 * @param string|array $where WHERE条件
 * @return bool
 */
function db_update($table, $data, $where) {
    $sets = array();
    
    foreach ($data as $key => $value) {
        if ($value === null) {
            $sets[] = "`{$key}` = NULL";
        } elseif (is_int($value) || is_float($value)) {
            $sets[] = "`{$key}` = " . $value;
        } else {
            $sets[] = "`{$key}` = '" . db_escape($value) . "'";
        }
    }
    
    $where_sql = '';
    if (is_array($where)) {
        $conditions = array();
        foreach ($where as $key => $value) {
            if ($value === null) {
                $conditions[] = "`{$key}` IS NULL";
            } elseif (is_int($value) || is_float($value)) {
                $conditions[] = "`{$key}` = " . $value;
            } else {
                $conditions[] = "`{$key}` = '" . db_escape($value) . "'";
            }
        }
        $where_sql = implode(' AND ', $conditions);
    } else {
        $where_sql = $where;
    }
    
    $sql = "UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE " . $where_sql;
    
    return db_query($sql) !== false;
}

/**
 * 删除数据
 * 
 * @param string $table 表名
 * @param string|array $where WHERE条件
 * @return bool
 */
function db_delete($table, $where) {
    $where_sql = '';
    if (is_array($where)) {
        $conditions = array();
        foreach ($where as $key => $value) {
            if ($value === null) {
                $conditions[] = "`{$key}` IS NULL";
            } elseif (is_int($value) || is_float($value)) {
                $conditions[] = "`{$key}` = " . $value;
            } else {
                $conditions[] = "`{$key}` = '" . db_escape($value) . "'";
            }
        }
        $where_sql = implode(' AND ', $conditions);
    } else {
        $where_sql = $where;
    }
    
    $sql = "DELETE FROM `{$table}` WHERE " . $where_sql;
    
    return db_query($sql) !== false;
}

/**
 * 转义字符串
 * 
 * @param string $str 要转义的字符串
 * @return string
 */
function db_escape($str) {
    $db = get_database();
    return mysqli_real_escape_string($db, $str);
}

/**
 * 获取记录总数
 * 
 * @param string $table 表名
 * @param string $where WHERE条件
 * @return int
 */
function db_count($table, $where = '1=1') {
    $sql = "SELECT COUNT(*) AS total FROM `{$table}` WHERE {$where}";
    $row = db_get_one($sql);
    return $row ? intval($row['total']) : 0;
}

/**
 * 获取最后执行的SQL错误
 * 
 * @return string
 */
function db_error() {
    $db = get_database();
    return mysqli_error($db);
}
