<?php
// JSON API: deadlines (list, add, delete) and contact messages
require 'db.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
header('Content-Type: application/json; charset=utf-8');

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
function field($name) {
    return isset($_POST[$name]) && is_string($_POST[$name]) ? trim($_POST[$name]) : '';
}
// Server-side validation: field => [regex, message]
function validate($rules) {
    $errors = [];
    foreach ($rules as $name => $rule) {
        if (!preg_match($rule[0], field($name))) $errors[$name] = $rule[1];
    }
    return $errors;
}

try {
    $db = db();
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';

    $email = ['/^(?=.{6,100}$)[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', 'Enter an email like name@example.com.'];
    $password = ['/^(?=.*[A-Za-z])(?=.*\d).{8,64}$/', 'Password: 8-64 characters with letters and numbers.'];
    $user = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

    if ($action === 'me') {
        respond(['name' => $user ? $_SESSION['name'] : null]);
    }
    if ($action === 'register' && $post) {
        $errors = validate(['name' => ['/^[\p{L} .\'-]{2,60}$/u', 'Name: 2-60 letters.'], 'email' => $email, 'password' => $password]);
        if ($errors) respond(['errors' => $errors], 422);
        $name = field('name');
        $mail = field('email');
        $hash = password_hash(field('password'), PASSWORD_DEFAULT);
        try {
            $s = $db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $s->bind_param('sss', $name, $mail, $hash);
            $s->execute();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) throw $e; // 1062 = duplicate email
            respond(['errors' => ['email' => 'This email is already registered.']], 422);
        }
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $db->insert_id, 'name' => $name];
        respond(['message' => 'Account created.'], 201);
    }
    if ($action === 'login' && $post) {
        $errors = validate(['email' => $email, 'password' => $password]);
        if ($errors) respond(['errors' => $errors], 422);
        $mail = field('email');
        $s = $db->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
        $s->bind_param('s', $mail);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row || !password_verify(field('password'), $row['password_hash'])) {
            respond(['message' => 'Wrong email or password.'], 401);
        }
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $row['id'], 'name' => $row['name']];
        respond(['message' => 'Logged in.'], 201);
    }
    if ($action === 'logout' && $post) {
        $_SESSION = [];
        session_destroy();
        respond(['message' => 'Logged out.']);
    }
    // Deadlines belong to the logged-in user
    if (in_array($action, ['list', 'add', 'delete'], true) && !$user) {
        respond(['message' => 'Please log in to manage your deadlines.'], 401);
    }
    if ($action === 'list') {
        $s = $db->prepare('SELECT id, title, due_date FROM deadlines WHERE user_id = ? ORDER BY due_date');
        $s->bind_param('i', $user);
        $s->execute();
        respond($s->get_result()->fetch_all(MYSQLI_ASSOC));
    }
    if ($action === 'add' && $post) {
        $errors = validate(['title' => ['/^[\p{L}\p{N} &.,()\'-]{3,80}$/u', 'Title: 3-80 letters, numbers or basic punctuation.'],
                            'due_date' => ['/^\d{4}-\d{2}-\d{2}$/', 'Date must be YYYY-MM-DD.']]);
        $title = field('title');
        $date = field('due_date');
        if (!isset($errors['due_date'])) {
            list($y, $m, $d) = array_map('intval', explode('-', $date));
            if (!checkdate($m, $d, $y)) $errors['due_date'] = 'That date does not exist.';
        }
        if ($errors) respond(['errors' => $errors], 422);
        $s = $db->prepare('INSERT INTO deadlines (user_id, title, due_date) VALUES (?, ?, ?)');
        $s->bind_param('iss', $user, $title, $date);
        $s->execute();
        respond(['message' => 'Deadline added.'], 201);
    }
    if ($action === 'delete' && $post) {
        $id = (int) field('id');
        $s = $db->prepare('DELETE FROM deadlines WHERE id = ? AND user_id = ?');
        $s->bind_param('ii', $id, $user);
        $s->execute();
        respond(['message' => 'Deadline deleted.']);
    }
    if ($action === 'contact' && $post) {
        $errors = validate(['name' => ['/^[\p{L} .\'-]{2,60}$/u', 'Name: 2-60 letters.'],
                            'email' => ['/^(?=.{6,100}$)[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', 'Enter an email like name@example.com.'],
                            'topic' => ['/^(General feedback|Suggest a resource|Report a problem)$/', 'Choose a topic.'],
                            'message' => ['/^.{10,1000}$/su', 'Message: 10-1000 characters.']]);
        if ($errors) respond(['errors' => $errors], 422);
        $v = [field('name'), field('email'), field('topic'), field('message')];
        $s = $db->prepare('INSERT INTO messages (name, email, topic, message) VALUES (?, ?, ?, ?)');
        $s->bind_param('ssss', ...$v);
        $s->execute();
        respond(['message' => 'Thank you. Your message was saved.'], 201);
    }
    respond(['message' => 'Unknown request.'], 400);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    respond(['message' => 'Database error. Please try again later.'], 500);
}
