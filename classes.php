<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$notice = '';


if (isset($_POST['delete_class'])) {

    $id = (int) $_POST['class_id'];
    $students_in_class = (int) scalar($conn, "SELECT COUNT(*) FROM students WHERE class_id=$id");
    if ($students_in_class > 0) {
        $notice = '<div class="alert alert-danger">Move the students to another class before deleting this class.</div>';
    } else {
        mysqli_begin_transaction($conn);
        $ok = mysqli_query($conn, "DELETE FROM teachers_classes WHERE class_id=$id")
            && mysqli_query($conn, "DELETE FROM classes WHERE id=$id");
        if ($ok) {
            mysqli_commit($conn);
            $notice = '<div class="alert alert-success">Class and teacher assignments deleted.</div>';
        } else {
            mysqli_rollback($conn);
            $notice = '<div class="alert alert-danger">Could not delete class. Check for linked records.</div>';
        }
    }
}


$classes = mysqli_query(
    $conn,
    'SELECT c.*, COUNT(s.id) AS student_count
     FROM classes c
     LEFT JOIN students s ON s.class_id=c.id
     GROUP BY c.id
     ORDER BY c.class_name'
);


app_header('Classes', 'classes');

?>

<div class="page-intro">

    <div>

        <h2>Classes</h2>

        <p>
            Organize your school’s classes and student allocation.
        </p>

    </div>


    <a
        class="btn btn-primary"
        href="add-classes.php">
        <i class="bi bi-plus-lg me-1"></i>
        Add class
    </a>

</div>


<?= $notice ?>


<div class="card">

    <div class="card-body p-4">

        <div class="table-responsive">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>
                            Class
                        </th>

                        <th>
                            Students
                        </th>

                        <th class="text-end">
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (mysqli_num_rows($classes)): ?>

                        <?php while ($c = mysqli_fetch_assoc($classes)): ?>

                            <tr>

                                <td class="fw-semibold">

                                    <span class="me-2 text-primary">

                                        <i class="bi bi-door-open"></i>

                                    </span>

                                    <?= e($c['class_name']) ?>

                                </td>


                                <!-- <td>

                                    <span class="badge badge-soft-success">

                                        <?= $c['student_count'] ?> students

                                    </span>

                                </td> -->


                                <td>

                                    <a
                                        href="class-students.php?id=<?= $c['id'] ?>"
                                        class="text-decoration-none">

                                        <span class="badge badge-soft-success">

                                            <?= $c['student_count'] ?> students

                                        </span>

                                    </a>

                                </td>


                                <td class="text-end">

                                    <form
                                        method="post"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this class?')">

                                        <input
                                            type="hidden"
                                            name="class_id"
                                            value="<?= $c['id'] ?>">


                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            name="delete_class">

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="3"
                                class="text-center py-5 text-muted">
                                No classes yet. Create your first class to get started.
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
