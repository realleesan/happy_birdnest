<?php
/**
 * Database Connection Class
 * Happy Bird's Nest
 * 
 * This file handles database connection using PDO with error handling
 */

class Database {
    private static $instance = null;
    private $connection;
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $charset;
    
    /**
     * Constructor - Private to prevent direct instantiation
     */
    private function __construct() {
        // Load configuration
        require_once __DIR__ . '/config.php';
        
        $this->host = DB_HOST;
        $this->dbname = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->charset = 'utf8mb4';
        
        try {
            $this->connect();
        } catch (PDOException $e) {
            $this->handleError($e);
            // Stop execution if connection fails
            die();
        }
    }
    
    /**
     * Get singleton instance
     * 
     * @return Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Establish database connection
     */
    private function connect() {
        $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Add a timeout to prevent long hangs
            PDO::ATTR_TIMEOUT            => 5, 
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset} COLLATE utf8mb4_unicode_ci"
        ];
        
        // No persistent connection for web scripts
        $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        
        // Set timezone
        $this->connection->exec("SET time_zone = '+07:00'");
    }
    
    /**
     * Get PDO connection
     * 
     * @return PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Execute a query and return results
     * 
     * @param string $sql SQL query
     * @param array $params Parameters for prepared statement
     * @return array|false
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            $this->handleError($e);
            return false;
        }
    }
    
    /**
     * Execute a query and return single row
     * 
     * @param string $sql SQL query
     * @param array $params Parameters for prepared statement
     * @return array|false
     */
    public function queryOne($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            $this->handleError($e);
            return false;
        }
    }
    
    /**
     * Execute INSERT, UPDATE, DELETE queries
     * 
     * @param string $sql SQL query
     * @param array $params Parameters for prepared statement
     * @return bool
     */
    public function execute($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            $this->handleError($e);
            return false;
        }
    }
    
    /**
     * Insert data and return last insert ID
     * 
     * @param string $sql SQL query
     * @param array $params Parameters for prepared statement
     * @return int|false Last insert ID or false on failure
     */
    public function insert($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $this->connection->lastInsertId();
        } catch (PDOException $e) {
            $this->handleError($e);
            return false;
        }
    }
    
    /**
     * Get count of rows
     * 
     * @param string $table Table name
     * @param string $where WHERE clause (optional)
     * @param array $params Parameters for WHERE clause
     * @return int
     */
    public function count($table, $where = '', $params = []) {
        try {
            $sql = "SELECT COUNT(*) as total FROM {$table}";
            if (!empty($where)) {
                $sql .= " WHERE {$where}";
            }
            
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            
            return (int)$result['total'];
        } catch (PDOException $e) {
            $this->handleError($e);
            return 0;
        }
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->connection->rollBack();
    }
    
    /**
     * Check if table exists
     * 
     * @param string $table Table name
     * @return bool
     */
    public function tableExists($table) {
        try {
            $result = $this->connection->query("SHOW TABLES LIKE '{$table}'");
            return $result->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Escape string for LIKE queries
     * 
     * @param string $string String to escape
     * @return string
     */
    public function escapeLike($string) {
        return str_replace(['%', '_'], ['\%', '\_'], $string);
    }
    
    /**
     * Handle database errors
     * 
     * @param PDOException $e Exception object
     */
    private function handleError($e) {
        // Log error
        error_log("Database Error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        
        // Check if it's an access denied error
        $is_access_denied = strpos($e->getMessage(), 'Access denied') !== false || 
                           strpos($e->getMessage(), '1044') !== false ||
                           strpos($e->getMessage(), '1045') !== false;
        
        // Show error in development mode or if access denied (to help fix config)
        if (defined('DEBUG_MODE') && DEBUG_MODE === true || $is_access_denied) {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 1px solid #f5c6cb; border-radius: 5px;'>";
            echo "<h3>Database Error</h3>";
            echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
            
            if ($is_access_denied) {
                echo "<div style='background: #fff3cd; color: #856404; padding: 15px; margin: 15px 0; border: 1px solid #ffeaa7; border-radius: 5px;'>";
                echo "<h4>Hướng dẫn sửa lỗi:</h4>";
                echo "<ol>";
                echo "<li>Đăng nhập vào <strong>cPanel</strong> của hosting</li>";
                echo "<li>Vào <strong>MySQL Databases</strong></li>";
                echo "<li>Kiểm tra tên database chính xác (có thể khác với username)</li>";
                echo "<li>Cập nhật <code>DB_NAME</code> trong file <code>includes/config.php</code></li>";
                echo "<li>Đảm bảo user <code>" . htmlspecialchars(DB_USER) . "</code> có quyền truy cập database</li>";
                echo "</ol>";
                echo "<p><strong>Lưu ý:</strong> Trên shared hosting, tên database thường có format: <code>username_dbname</code> hoặc <code>username_db</code></p>";
                echo "</div>";
            }
            
            echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
            echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
            echo "</div>";
        } else {
            // In production, show generic error
            echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border: 1px solid #f5c6cb; border-radius: 5px;'>";
            echo "<h3>Đã xảy ra lỗi</h3>";
            echo "<p>Xin lỗi, đã có lỗi xảy ra. Vui lòng thử lại sau.</p>";
            echo "</div>";
        }
        // Stop execution immediately after a database error
        die();
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Close connection on destruct
     */
    public function __destruct() {
        $this->connection = null;
    }
}

/**
 * Helper function to get database instance
 * 
 * @return Database
 */
function getDB() {
    return Database::getInstance();
}

/**
 * Helper function to get PDO connection
 * 
 * @return PDO
 */
function getConnection() {
    return Database::getInstance()->getConnection();
}
?>
