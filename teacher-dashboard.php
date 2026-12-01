<?php

session_start();

require_once('./config.php');
require_once('./includes/layout.php');


/* ================= TEACHER LOGIN CHECK ================= */

if (current_role() !== 'teacher') {
    header('Location: teacher-login.php');
    exit();
}


/* ================= TEACHER DATA ================= */

$teacher_id = (int)$_SESSION['TEACHER_ID'];

$student_count = scalar(
    $conn,
    "SELECT COUNT(DISTINCT s.id) FROM students s INNER JOIN teachers_classes tc ON tc.teacher_id = $teacher_id AND tc.class_id = s.class_id WHERE s.teacher_id = $teacher_id"
);

$class_rows = mysqli_query(
    $conn,
    "SELECT c.class_name, COUNT(s.id) AS students
     FROM students s
     LEFT JOIN classes c ON c.id = s.class_id
     INNER JOIN teachers_classes tc ON tc.teacher_id = $teacher_id AND tc.class_id = s.class_id
     WHERE s.teacher_id = $teacher_id
     GROUP BY s.class_id
     ORDER BY c.class_name"
);

$students = mysqli_query(
    $conn,
    "SELECT s.name, s.email, c.class_name
     FROM students s
     LEFT JOIN classes c ON c.id = s.class_id
     INNER JOIN teachers_classes tc ON tc.teacher_id = $teacher_id AND tc.class_id = s.class_id
     WHERE s.teacher_id = $teacher_id
     ORDER BY s.name
     LIMIT 8"
);

app_header('Teacher Dashboard', 'teacher-dashboard');

?>

<div class="page-intro">

    <div>
        <h2>Welcome, <?= e($_SESSION['TEACHERS_ADMINS_NAME']) ?></h2>

        <p>Your teaching overview and assigned students.</p>
    </div>

</div>


<!-- ================= SUMMARY ================= -->
<div class="row g-4 mb-4">

    <div class="col-md-5">

        <div class="card stat-card">

            <div class="card-body p-4 d-flex justify-content-between">

                <div>
                    <div class="text-muted small fw-semibold">
                        ASSIGNED STUDENTS
                    </div>

                    <div class="display-5 fw-bold mt-2">
                        <?= $student_count ?>
                    </div>

                    <a href="students.php" class="small text-decoration-none">
                        View my students →
                    </a>
                </div>

                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-people"></i>
                </div>

            </div>

        </div>

    </div>


    <!-- ================= MY CLASSES ================= -->
    <div class="col-md-7">

        <div class="card h-100">

            <div class="card-body p-4">

                <h5 class="fw-bold">My classes</h5>

                <div class="d-flex flex-wrap gap-2 mt-3">

                    <?php if (mysqli_num_rows($class_rows)): ?>

                        <?php while ($class = mysqli_fetch_assoc($class_rows)): ?>

                            <span class="badge text-bg-light border p-2 text-dark">
                                <i class="bi bi-door-open me-1"></i>
                                <?= e($class['class_name'] ?? 'Unassigned') ?>
                                ·
                                <?= $class['students'] ?> students
                            </span>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <span class="text-muted">No class assignment yet.</span>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- ================= ASSIGNED STUDENTS ================= -->
<div class="card">

    <div class="card-body p-4">

        <div class="d-flex justify-content-between">

            <h5 class="fw-bold">Assigned students</h5>

            <a href="students.php" class="btn btn-sm btn-primary">
                View all
            </a>

        </div>

        <div class="table-responsive mt-3">

            <table class="table">

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Email</th>
                    </tr>
                </thead>

                <tbody>

                    <?php while ($student = mysqli_fetch_assoc($students)): ?>

                        <tr>
                            <td class="fw-semibold">
                                <?= e($student['name']) ?>
                            </td>

                            <td>
                                <?= e($student['class_name'] ?? 'Unassigned') ?>
                            </td>

                            <td>
                                <?= e($student['email']) ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php app_footer(); ?>
