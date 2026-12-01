<?php

/* ================= ACCESS HELPERS ================= */

function require_admin()
{
    if (!isset($_SESSION['ADMINS_ID'])) {
        header('Location: login.php');
        exit();
    }
}

function current_role()
{
    if (isset($_SESSION['ADMINS_ID'])) {
        return 'admin';
    }

    if (isset($_SESSION['TEACHERS_ADMINS_ID'])) {
        return 'teacher';
    }

    if (isset($_SESSION['PARENTS_ADMINS_ID'])) {
        return 'parent';
    }

    return null;
}

function require_authenticated()
{
    if (!current_role()) {
        header('Location: login.php');
        exit();
    }
}


/* ================= SMALL HELPERS ================= */

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function table_exists($conn, $table)
{
    $safe_table = mysqli_real_escape_string($conn, $table);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$safe_table'");

    return mysqli_num_rows($result) > 0;
}

function scalar($conn, $sql, $default = 0)
{
    $result = mysqli_query($conn, $sql);
    $row = $result ? mysqli_fetch_row($result) : null;

    return $row[0] ?? $default;
}


/* ================= SHARED PAGE HEADER ================= */

function app_header($title, $active = '')
{
    $role = current_role();

    $name = $_SESSION['ADMINS_NAME']
        ?? $_SESSION['TEACHERS_ADMINS_NAME']
        ?? $_SESSION['PARENTS_ADMINS_NAME']
        ?? 'User';
    $home = $role === 'teacher' ? 'teacher-dashboard.php' : ($role === 'parent' ? 'parent-dashboard.php' : 'dashboard.php');

    $items = [
        'dashboard' => ['dashboard.php', 'speedometer2', 'Dashboard'],
        'students' => ['students.php', 'people', 'Students'],
        'classes' => ['classes.php', 'door-open', 'Classes'],
        'attendance' => ['attendance.php', 'calendar-check', 'Attendance'],
        'grades' => ['grades.php', 'journal-check', 'Grades'],
        'fees' => ['fees.php', 'cash-stack', 'Fees'],
        'teachers' => ['teachers.php', 'person-workspace', 'Teachers'],
        'parents' => ['parents.php', 'people-fill', 'Parents'],
    ];

    if ($role === 'teacher') {
        $items = [
            'teacher-dashboard' => ['teacher-dashboard.php', 'speedometer2', 'My Dashboard'],
            'students' => ['students.php', 'people', 'My Students'],
        ];
    }

    if ($role === 'parent') {
        $items = [
            'parent-dashboard' => ['parent-dashboard.php', 'speedometer2', 'My Dashboard'],
            'students' => ['students.php', 'people', 'My Children'],
        ];
    }
?>
<!doctype html>
<html lang="en">
<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($title) ?> | EduTrack</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/app.css?v=8" rel="stylesheet">
    <link href="assets/overrides.css?v=3" rel="stylesheet">

</head>

<body class="<?= $active === 'dashboard' ? 'dashboard-page' : '' ?>">

    <div class="app-shell">

        <!-- ================= DESKTOP SIDEBAR ================= -->
        <aside class="app-sidebar" id="appSidebar">

            <a class="brand" href="<?= e($home) ?>">
                    <span class="brand-mark">
                    <i class="bi bi-mortarboard-fill"></i>
                </span>

                <span>
                    EduTrack
                    <small>School Management</small>
                </span>
            </a>

            <nav class="sidebar-nav">

                <?php foreach ($items as $key => $item): ?>

                    <a
                        class="<?= $active === $key ? 'active' : '' ?>"
                        href="<?= $item[0] ?>"
                    >
                        <i class="bi bi-<?= $item[1] ?>"></i>
                        <?= $item[2] ?>
                    </a>

                <?php endforeach; ?>

                <a class="nav-signout" href="logout.php">
                    <i class="bi bi-box-arrow-left"></i>
                    Sign out
                </a>

            </nav>

        </aside>


        <!-- ================= MAIN CONTENT ================= -->
        <main class="app-main">

            <header class="app-topbar">

                <button
                    class="btn topbar-menu-toggle"
                    type="button"
                    aria-controls="appSidebar mobileMenu"
                    aria-expanded="true"
                    aria-label="Toggle navigation menu"
                >
                    <i class="bi bi-list fs-3"></i>
                </button>

                <div class="topbar-page-title">
                    <span class="eyebrow">SCHOOL ADMINISTRATION</span>
                    <h1><?= e($title) ?></h1>
                </div>

                <div class="topbar-actions">

                    <div class="user-badge">
                        <span class="user-avatar"><?= e(strtoupper(substr($name, 0, 1))) ?></span>
                        <span class="user-name"><?= e($name) ?></span>
                    </div>

                    <a class="btn btn-sm btn-outline-danger topbar-signout" href="logout.php">
                        <i class="bi bi-box-arrow-right me-1"></i>
                        <span>Sign out</span>
                    </a>

                </div>

            </header>

            <div class="app-content">


                <!-- ================= MOBILE SIDEBAR ================= -->
                <div
                    class="offcanvas offcanvas-start app-mobile-menu"
                    tabindex="-1"
                    id="mobileMenu"
                >

                    <div class="offcanvas-header">
                        <h5>EduTrack</h5>

                        <button
                            class="btn-close"
                            data-bs-dismiss="offcanvas"
                        ></button>
                    </div>

                    <div class="offcanvas-body">

                        <nav class="sidebar-nav">

                            <?php foreach ($items as $key => $item): ?>

                                <a
                                    class="<?= $active === $key ? 'active' : '' ?>"
                                    href="<?= $item[0] ?>"
                                >
                                    <i class="bi bi-<?= $item[1] ?>"></i>
                                    <?= $item[2] ?>
                                </a>

                            <?php endforeach; ?>

                            <a class="nav-signout" href="logout.php">
                                <i class="bi bi-box-arrow-left"></i>
                                Sign out
                            </a>

                        </nav>

                    </div>

                </div>

<?php
}


/* ================= SHARED PAGE FOOTER ================= */

function app_footer()
{
?>

            </div>

        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (() => {
        const toggle = document.querySelector('.topbar-menu-toggle');
        if (!toggle) return;
        toggle.addEventListener('click', (event) => {
            if (window.matchMedia('(min-width: 992px)').matches) {
                event.preventDefault();
                const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                toggle.setAttribute('aria-expanded', String(!isCollapsed));
                toggle.setAttribute('aria-label', isCollapsed ? 'Show navigation menu' : 'Hide navigation menu');
            } else {
                const menu = document.getElementById('mobileMenu');
                if (menu && window.bootstrap) bootstrap.Offcanvas.getOrCreateInstance(menu).toggle();
            }
        });
    })();
    </script>

</body>
</html>

<?php
}
?>
