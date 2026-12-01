<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$class_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($class_id <= 0) {
    header("Location: classes.php");
    exit;
}


/* Get class information */

$class_query = mysqli_query(
    $conn,
    "SELECT * FROM classes WHERE id=$class_id"
);

$class = mysqli_fetch_assoc($class_query);

if (!$class) {
    header("Location: classes.php");
    exit;
}


/* Get students of this class */

$students = mysqli_query(
    $conn,
    "SELECT *
     FROM students
     WHERE class_id=$class_id
     ORDER BY name"
);


/* Student count */

$student_count = mysqli_num_rows($students);


app_header('Class Students', 'classes');

?>

<div class="page-intro">

    <div>

        <h2>
            <?= e($class['class_name']) ?>
        </h2>

        <p>
            View all students assigned to this class.
        </p>

    </div>


    <a
        href="classes.php"
        class="btn btn-outline-secondary"
    >
        <i class="bi bi-arrow-left me-1"></i>
        Back to Classes
    </a>

</div>


<div class="card mb-4">

    <div class="card-body p-4">

        <div class="d-flex align-items-center justify-content-between">

            <div>

                <h5 class="mb-1">
                    <?= e($class['class_name']) ?>
                </h5>

                <p class="text-muted mb-0">
                    Students enrolled in this class
                </p>

            </div>


            <div>

                <span class="badge badge-soft-success fs-6">

                    <i class="bi bi-people me-1"></i>

                    <?= $student_count ?> Students

                </span>

            </div>

        </div>

    </div>

</div>


<div class="card">

    <div class="card-body p-4">

        <div class="table-responsive">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>
                            #
                        </th>

                        <th>
                            Student
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Phone
                        </th>

                        <th>
                            Age
                        </th>

                        <th>
                            Gender
                        </th>

                        <th>
                            Course
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if ($student_count > 0): ?>

                        <?php $i = 1; ?>

                        <?php while ($student = mysqli_fetch_assoc($students)): ?>

                            <tr>

                                <td>
                                    <?= $i++ ?>
                                </td>


                                <td>

                                    <div class="d-flex align-items-center">

                                        <?php if (!empty($student['image'])): ?>

                                            <img
                                                src="uploads/<?= e($student['image']) ?>"
                                                width="42"
                                                height="42"
                                                class="rounded-circle me-2"
                                                style="object-fit: cover;"
                                                alt="Student"
                                            >

                                        <?php else: ?>

                                            <div
                                                class="rounded-circle bg-light d-flex align-items-center justify-content-center me-2"
                                                style="width:42px;height:42px;"
                                            >

                                                <i class="bi bi-person text-muted"></i>

                                            </div>

                                        <?php endif; ?>


                                        <div>

                                            <div class="fw-semibold">

                                                <?= e($student['name']) ?>

                                            </div>

                                            <small class="text-muted">

                                                ID: <?= $student['id'] ?>

                                            </small>

                                        </div>

                                    </div>

                                </td>


                                <td>

                                    <?= e($student['email']) ?>

                                </td>


                                <td>

                                    <?= e($student['phone']) ?>

                                </td>


                                <td>

                                    <?= e($student['age']) ?>

                                </td>


                                <td>

                                    <?= e($student['gender']) ?>

                                </td>


                                <td>

                                    <?= e($student['course']) ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>


                    <?php else: ?>

                        <tr>

                            <td
                                colspan="7"
                                class="text-center py-5 text-muted"
                            >

                                <i class="bi bi-people fs-1 d-block mb-2"></i>

                                No students are assigned to this class yet.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<?php

app_footer();

?>