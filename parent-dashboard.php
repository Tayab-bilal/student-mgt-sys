
<?php

session_start();

require_once('./config.php');
require_once('./includes/layout.php');


/* ================= PARENT LOGIN CHECK ================= */

if (current_role() !== 'parent') {
    header('Location: parents-login.php');
    exit();
}


/* ================= PARENT DATA ================= */

$parent_id = (int)$_SESSION['PARENT_ID'];


/* ================= MY CHILDREN COUNT ================= */

$student_count = scalar(
    $conn,
    "SELECT COUNT(*)
     FROM students
     WHERE parent_id = $parent_id"
);


/* ================= MY CHILDREN / CLASSES ================= */

$class_rows = mysqli_query(
    $conn,
    "SELECT c.class_name, COUNT(s.id) AS students
     FROM students s
     LEFT JOIN classes c ON c.id = s.class_id
     WHERE s.parent_id = $parent_id
     GROUP BY s.class_id
     ORDER BY c.class_name"
);


/* ================= MY CHILDREN ================= */

$students = mysqli_query(
    $conn,
    "SELECT 
        s.name,
        s.email,
        c.class_name,
        t.name AS teacher_name
     FROM students s
     LEFT JOIN classes c ON c.id = s.class_id
     LEFT JOIN teachers t ON t.id = s.teacher_id
     WHERE s.parent_id = $parent_id
     ORDER BY s.name
     LIMIT 8"
);


/* ================= HEADER ================= */

app_header('Parent Dashboard', 'parent-dashboard');

?>

<div class="page-intro">

    <div>

        <h2>
            Welcome, <?= e($_SESSION['PARENTS_ADMINS_NAME']) ?>
        </h2>

        <p>
            Your children's school overview and assigned classes.
        </p>

    </div>

</div>


<!-- ================= SUMMARY ================= -->

<div class="row g-4 mb-4">


    <!-- ================= MY CHILDREN ================= -->

    <div class="col-md-5">

        <div class="card stat-card">

            <div class="card-body p-4 d-flex justify-content-between">

                <div>

                    <div class="text-muted small fw-semibold">
                        MY CHILDREN
                    </div>

                    <div class="display-5 fw-bold mt-2">
                        <?= $student_count ?>
                    </div>

                    <a href="students.php"
                       class="small text-decoration-none">

                        View my children →

                    </a>

                </div>


                <div class="stat-icon bg-primary-subtle text-primary">

                    <i class="bi bi-people"></i>

                </div>

            </div>

        </div>

    </div>


    <!-- ================= MY CHILDREN'S CLASSES ================= -->

    <div class="col-md-7">

        <div class="card h-100">

            <div class="card-body p-4">

                <h5 class="fw-bold">
                    My children's classes
                </h5>


                <div class="d-flex flex-wrap gap-2 mt-3">

                    <?php if (mysqli_num_rows($class_rows)): ?>

                        <?php while ($class = mysqli_fetch_assoc($class_rows)): ?>

                            <span class="badge text-bg-light border p-2 text-dark">

                                <i class="bi bi-door-open me-1"></i>

                                <?= e($class['class_name'] ?? 'Unassigned') ?>

                                ·

                                <?= $class['students'] ?> student

                            </span>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <span class="text-muted">
                            No class assignment yet.
                        </span>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- ================= MY CHILDREN ================= -->

<div class="card">

    <div class="card-body p-4">

        <div class="d-flex justify-content-between">

            <h5 class="fw-bold">
                My children
            </h5>

            <a href="students.php"
               class="btn btn-sm btn-primary">

                View all

            </a>

        </div>


        <div class="table-responsive mt-3">

            <table class="table">

                <thead>

                    <tr>

                        <th>Student</th>

                        <th>Class</th>

                        <th>Teacher</th>

                        <th>Email</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (mysqli_num_rows($students)): ?>

                        <?php while ($student = mysqli_fetch_assoc($students)): ?>

                            <tr>

                                <td class="fw-semibold">

                                    <?= e($student['name']) ?>

                                </td>


                                <td>

                                    <?= e(
                                        $student['class_name']
                                        ?? 'Unassigned'
                                    ) ?>

                                </td>


                                <td>

                                    <?= e(
                                        $student['teacher_name']
                                        ?? 'Unassigned'
                                    ) ?>

                                </td>


                                <td>

                                    <?= e($student['email']) ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="4"
                                class="text-center text-muted py-4">

                                No children assigned yet.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<?php app_footer(); ?>

