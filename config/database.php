<?php
/**
 * Database Configuration
 * Cấu hình kết nối MySQL
 */

// Cấu hình database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_management');
define('DB_CHARSET', 'utf8mb4');

// Tạo kết nối
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Kiểm tra kết nối
if (!$conn) {
    die("Kết nối database thất bại: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, DB_CHARSET);

// Hàm lấy kết nối
function getConnection() {
    global $conn;
    return $conn;
}

// Hàm đóng kết nối
function closeConnection() {
    global $conn;
    if ($conn) {
        mysqli_close($conn);
    }
}

// Hàm escape string để tránh SQL Injection
function escape($str) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($str));
}

// Hàm thực thi query
function query($sql, $params = [], $types = '') {
    global $conn;

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("SQL Prepare Error: " . mysqli_error($conn));
            return false;
        }

        // Nếu không chỉ định types, tự động phát hiện
        if (empty($types)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
        }

        $stmt->bind_param($types, ...$params);

        if (!$stmt->execute()) {
            error_log("SQL Execute Error: " . $stmt->error);
            $stmt->close();
            return false;
        }

        // Kiểm tra xem có result set không (SELECT query)
        if ($stmt->field_count > 0) {
            // SELECT query - có result set
            $result = $stmt->get_result();
            $stmt->close();
            return $result;
        } else {
            // INSERT/UPDATE/DELETE - không có result set
            // Trả về true nếu execute thành công, không cần kiểm tra affected_rows
            // vì có thể update với giá trị giống nhau (affected_rows = 0)
            $stmt->close();
            return true;
        }
    }

    $result = mysqli_query($conn, $sql);
    if (!$result) {
        error_log("SQL Error: " . mysqli_error($conn));
        return false;
    }
    return $result;
}

// Hàm lấy một dòng dữ liệu
function fetchOne($sql, $params = [], $types = '') {
    global $conn;

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            // Tự động phát hiện types nếu không chỉ định
            if (empty($types)) {
                $types = '';
                foreach ($params as $param) {
                    if (is_int($param)) {
                        $types .= 'i';
                    } elseif (is_float($param)) {
                        $types .= 'd';
                    } else {
                        $types .= 's';
                    }
                }
            }

            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = $result->fetch_assoc();
            $stmt->close();
            return $data;
        }
        return null;
    }

    $result = query($sql);
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

// Hàm lấy nhiều dòng dữ liệu
function fetchAll($sql, $params = [], $types = '') {
    global $conn;

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            // Tự động phát hiện types nếu không chỉ định
            if (empty($types)) {
                $types = '';
                foreach ($params as $param) {
                    if (is_int($param)) {
                        $types .= 'i';
                    } elseif (is_float($param)) {
                        $types .= 'd';
                    } else {
                        $types .= 's';
                    }
                }
            }

            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $stmt->close();
            return $data;
        }
        return [];
    }

    $result = query($sql);
    $data = [];
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
    }
    return $data;
}

// Hàm đếm số dòng
function countRows($table, $whereClause = '', $params = [], $types = '') {
    global $conn;
    $sql = "SELECT COUNT(*) as total FROM $table $whereClause";

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            // Tự động phát hiện types nếu không chỉ định
            if (empty($types)) {
                $types = '';
                foreach ($params as $param) {
                    if (is_int($param)) {
                        $types .= 'i';
                    } elseif (is_float($param)) {
                        $types .= 'd';
                    } else {
                        $types .= 's';
                    }
                }
            }

            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            return $row['total'] ?? 0;
        }
    } else {
        $result = mysqli_query($conn, $sql);
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            return $row['total'] ?? 0;
        }
    }
    return 0;
}

// Hàm lấy ID vừa insert
function getLastInsertId() {
    global $conn;
    return mysqli_insert_id($conn);
}
?>
