<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/auth_helpers.php';

$roles = [
    'admin' => ['Administrator', 'bi-shield-lock', 'login.php?role=admin', 'dashboard.php'],
    'teacher' => ['Teacher', 'bi-person-workspace', 'teacher-login.php', 'teacher-dashboard.php'],
    'parent' => ['Parent', 'bi-people', 'parents-login.php', 'parent-dashboard.php'],
];
$role = strtolower($_GET['role'] ?? $_POST['role'] ?? 'admin');
if (!isset($roles[$role])) $role = 'admin';
if (current_role()) {
    $destinations = ['admin'=>'dashboard.php','teacher'=>'teacher-dashboard.php','parent'=>'parent-dashboard.php'];
    header('Location: ' . $destinations[current_role()]);
    exit();
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } elseif (!authenticate_portal($conn, $role, $email, $password)) {
        $error = 'Email or password is incorrect.';
    }
}
[$roleName, $roleIcon] = $roles[$role];
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($roleName) ?> sign in | EduTrack</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/app.css?v=6" rel="stylesheet"><link href="assets/overrides.css?v=3" rel="stylesheet">
<style>
body.auth-page{min-height:100vh;background:#f4f6fb;color:#243149;display:grid;place-items:center;padding:24px;background-image:radial-gradient(circle at 12% 10%,rgba(66,99,235,.08),transparent 28%),radial-gradient(circle at 90% 85%,rgba(20,184,166,.07),transparent 25%)}
.auth-shell{width:min(100%,920px);display:grid;grid-template-columns:1fr 1fr;overflow:hidden;border:1px solid #e7ebf2;border-radius:18px;background:white;box-shadow:0 22px 70px rgba(29,41,57,.09)}
.auth-brand{background:#17243b;color:white;padding:54px 42px;display:flex;flex-direction:column;justify-content:space-between;min-height:550px;position:relative;overflow:hidden}
.auth-brand:after{content:"";position:absolute;width:300px;height:300px;border:1px solid rgba(255,255,255,.12);border-radius:50%;right:-135px;bottom:-130px;box-shadow:0 0 0 32px rgba(255,255,255,.025),0 0 0 68px rgba(255,255,255,.025)}
.auth-brand-logo{font-size:16px;font-weight:700;letter-spacing:.01em}.auth-brand-logo i{color:#90a8ff;margin-right:9px;font-size:20px}
.auth-brand h1{font-size:29px;line-height:1.22;font-weight:700;max-width:350px;margin:0 0 14px;letter-spacing:-.03em}.auth-brand p{color:#b7c2d3;font-size:13px;line-height:1.7;max-width:335px;margin:0}
.auth-brand-foot{font-size:11px;color:#94a3b8;position:relative;z-index:1}
.auth-form-wrap{padding:45px 44px;display:flex;flex-direction:column;justify-content:center}.auth-eyebrow{font-size:10px;font-weight:700;letter-spacing:.12em;color:#8490a3}.auth-heading{font-size:22px;font-weight:700;color:#1d2939;margin:7px 0 5px}.auth-subtitle{font-size:12px;color:#8490a3;margin:0 0 22px}
.auth-role-switch{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin-bottom:23px}.auth-role-switch a{display:flex;align-items:center;justify-content:center;gap:6px;padding:9px 5px;border:1px solid #e8ecf3;border-radius:8px;text-decoration:none;color:#667085;font-size:11px;font-weight:600}.auth-role-switch a.active{color:#3555d7;background:#edf1ff;border-color:#dbe3ff}.auth-role-switch i{font-size:13px}
.auth-form-wrap .form-label{font-size:11px;color:#475467;font-weight:650;margin-bottom:6px}.auth-form-wrap .form-control{height:44px;border-color:#e1e6ef;border-radius:8px;font-size:13px;padding:10px 12px}.auth-form-wrap .form-control:focus{border-color:#8da2f7;box-shadow:0 0 0 3px rgba(66,99,235,.11)}.auth-submit{height:44px;border:0;border-radius:8px;background:#4263eb;color:#fff;font-size:13px;font-weight:650;margin-top:6px}.auth-submit:hover{background:#3555d7}.auth-secure{display:flex;align-items:center;gap:7px;color:#98a2b3;font-size:10px;margin-top:20px}.auth-error{border-radius:8px;font-size:12px;padding:10px 12px}
@media(max-width:720px){body.auth-page{padding:14px}.auth-shell{max-width:440px;grid-template-columns:1fr}.auth-brand{min-height:0;padding:23px 24px}.auth-brand h1,.auth-brand p,.auth-brand-foot{display:none}.auth-form-wrap{padding:28px 24px 30px}.auth-brand-logo{font-size:15px}}
</style></head>
<body class="auth-page">
<main class="auth-shell">
<section class="auth-brand"><div class="auth-brand-logo"><i class="bi bi-mortarboard-fill"></i>EduTrack</div><div><h1>Your school, clearly in view.</h1><p>One secure place for student records, class assignments, attendance, and school operations.</p></div><div class="auth-brand-foot">Student Management System · <?= date('Y') ?></div></section>
<section class="auth-form-wrap">
<div class="auth-eyebrow">SECURE PORTAL</div><h2 class="auth-heading">Sign in as <?= e($roleName) ?></h2><p class="auth-subtitle">Use the email and password provided for your account.</p>
<nav class="auth-role-switch" aria-label="Choose portal"><?php foreach($roles as $key=>$item): ?><a class="<?= $role===$key?'active':'' ?>" href="<?= e($item[2]) ?>"><i class="bi <?= e($item[1]) ?>"></i><?= e($item[0]) ?></a><?php endforeach; ?></nav>
<?php if($error): ?><div class="alert alert-danger auth-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="login.php?role=<?= e($role) ?>" autocomplete="on">
<input type="hidden" name="role" value="<?= e($role) ?>">
<div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" type="email" name="email" autocomplete="username" placeholder="name@school.com" required autofocus></div>
<div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" id="password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required></div>
<button class="btn auth-submit w-100" type="submit"><i class="bi bi-box-arrow-in-right me-2"></i>Sign in</button>
</form><div class="auth-secure"><i class="bi bi-shield-check"></i>Authorized school accounts only</div>
</section></main></body></html>
