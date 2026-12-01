<?php
function clear_auth_session()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function authenticate_portal(mysqli $conn, string $role, string $email, string $password): bool
{
    $tables = [
        'admin' => ['admins', 'dashboard.php'],
        'teacher' => ['teachers_admins', 'teacher-dashboard.php'],
        'parent' => ['parents_admins', 'parent-dashboard.php'],
    ];
    if (!isset($tables[$role])) return false;
    [$table, $destination] = $tables[$role];
    $stmt = $conn->prepare("SELECT * FROM `$table` WHERE email = ? LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $account = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$account || !password_verify($password, (string)($account['password'] ?? ''))) return false;

    session_regenerate_id(true);
    $_SESSION = [];
    if ($role === 'admin') {
        $_SESSION['ADMINS_ID'] = (int)$account['id'];
        $_SESSION['ADMINS_NAME'] = $account['name'];
        $_SESSION['ADMINS_EMAIL'] = $account['email'];
    } elseif ($role === 'teacher') {
        $_SESSION['TEACHERS_ADMINS_ID'] = (int)$account['id'];
        $_SESSION['TEACHER_ID'] = (int)$account['teacher_id'];
        $_SESSION['TEACHERS_ADMINS_NAME'] = $account['name'];
        $_SESSION['TEACHERS_ADMINS_EMAIL'] = $account['email'];
    } else {
        $_SESSION['PARENTS_ADMINS_ID'] = (int)$account['id'];
        $_SESSION['PARENT_ID'] = (int)$account['parent_id'];
        $_SESSION['PARENTS_ADMINS_NAME'] = $account['name'];
        $_SESSION['PARENTS_ADMINS_EMAIL'] = $account['email'];
    }
    header('Location: ' . $destination);
    exit();
}
?>
