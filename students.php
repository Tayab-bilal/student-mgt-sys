<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_authenticated();


$role = current_role();

$notice = '';


if ($role === 'admin' && isset($_POST['delete_student'])) {

    $id = (int) $_POST['id'];

    $notice = mysqli_query(
        $conn,
        "DELETE FROM students WHERE id=$id"
    )
        ? '<div class="alert alert-success">Student deleted.</div>'
        : '<div class="alert alert-danger">Could not delete student.</div>';
}


$where = '';


if ($role === 'teacher') {

    $where = ' WHERE s.teacher_id=' . (int) $_SESSION['TEACHER_ID']
        . ' AND EXISTS (SELECT 1 FROM teachers_classes tc WHERE tc.teacher_id=s.teacher_id AND tc.class_id=s.class_id)';

}


if ($role === 'parent') {

    $where = ' WHERE s.parent_id=' . (int) $_SESSION['PARENT_ID'];

}


$students = mysqli_query(
    $conn,
    'SELECT s.*,
            c.class_name,
            t.name AS teacher_name,
            p.name AS parent_name
     FROM students s
     LEFT JOIN classes c ON c.id=s.class_id
     LEFT JOIN teachers t ON t.id=s.teacher_id
     LEFT JOIN parents p ON p.id=s.parent_id'
     . $where .
     ' ORDER BY s.id DESC'
);


$heading = $role === 'teacher'
    ? 'My Students'
    : ($role === 'parent'
        ? 'My Children'
        : 'Students'
    );


$description = $role === 'teacher'
    ? 'Students assigned to your classes.'
    : ($role === 'parent'
        ? 'View your children’s enrolled class and teacher.'
        : 'Central directory of students, classes and assigned guardians.'
    );


app_header($heading, 'students');

?>


<div class="page-intro">

    <div>

        <h2>
            <?= $heading ?>
        </h2>

        <p>
            <?= $description ?>
        </p>

    </div>


    <?php if ($role === 'admin'): ?>

        <a
            class="btn btn-primary"
            href="add-students.php"
        >

            <i class="bi bi-person-plus me-1"></i>

            Add student

        </a>

    <?php endif; ?>

</div>


<?= $notice ?>


<div class="card">

    <div class="card-body p-4">

        <div class="table-responsive">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>
                            Student
                        </th>

                        <th>
                            Class / Course
                        </th>

                        <th>
                            Teacher
                        </th>


                        <?php if ($role === 'admin'): ?>

                            <th>
                                Parent
                            </th>

                        <?php endif; ?>


                        <th>
                            Contact
                        </th>


                        <?php if ($role === 'admin'): ?>

                            <th class="text-end">
                                Action
                            </th>

                        <?php endif; ?>

                    </tr>

                </thead>


                <tbody>


                    <?php if (mysqli_num_rows($students)): ?>


                        <?php while ($s = mysqli_fetch_assoc($students)): ?>

                            <tr>


                                <!-- Student -->

                                <td class="fw-semibold">

                                    <?= e($s['name']) ?>

                                    <div class="small text-muted">

                                        <?= e($s['email']) ?>

                                    </div>

                                </td>


                                <!-- Class / Course -->

                                <td>

                                    <?= e($s['class_name'] ?? 'Unassigned') ?>

                                    <div class="small text-muted">

                                        <?= e($s['course'] ?? '') ?>

                                    </div>

                                </td>


                                <!-- Teacher -->

                                <td>

                                    <?= e($s['teacher_name'] ?? '—') ?>

                                </td>


                                <!-- Parent -->

                                <?php if ($role === 'admin'): ?>

                                    <td>

                                        <?= e($s['parent_name'] ?? '—') ?>

                                    </td>

                                <?php endif; ?>


                                <!-- Contact -->

                                <td>

                                    <?= e($s['phone']) ?>

                                </td>


                                <!-- Action -->

                                <?php if ($role === 'admin'): ?>

                                    <td class="text-end">


                                        <a
                                            class="btn btn-sm btn-outline-primary"
                                            href="edit-students.php?id=<?= $s['id'] ?>"
                                        >

                                            <i class="bi bi-pencil"></i>

                                        </a>


                                        <form
                                            method="post"
                                            class="d-inline"
                                            onsubmit="return confirm('Delete this student and related records?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= $s['id'] ?>"
                                            >


                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                name="delete_student"
                                            >

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </form>


                                    </td>

                                <?php endif; ?>


                            </tr>

                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td
                                colspan="<?= $role === 'admin' ? 6 : 4 ?>"
                                class="text-center py-5 text-muted"
                            >

                                No students are assigned to your account yet.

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
