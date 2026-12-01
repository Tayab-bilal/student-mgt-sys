<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();


$notice = '';


// =====================================================
// DELETE TEACHER
// =====================================================

if (isset($_POST['delete_teacher'])) {

    $id = (int) $_POST['id'];
    $assigned = (int) scalar($conn, "SELECT COUNT(*) FROM students WHERE teacher_id=$id");
    if ($assigned > 0) {
        $notice = '<div class="alert alert-danger">Reassign this teacher’s students before deleting the teacher.</div>';
    } else {
        mysqli_begin_transaction($conn);
        $ok = mysqli_query($conn, "DELETE FROM teachers_admins WHERE teacher_id=$id")
            && mysqli_query($conn, "DELETE FROM teachers_classes WHERE teacher_id=$id")
            && mysqli_query($conn, "DELETE FROM teachers WHERE id=$id");
        if ($ok) {
            mysqli_commit($conn);
            $notice = '<div class="alert alert-success">Teacher and portal access deleted.</div>';
        } else {
            mysqli_rollback($conn);
            $notice = '<div class="alert alert-danger">Could not delete teacher. Check for remaining linked records.</div>';
        }
    }
}


// =====================================================
// SELECTED CLASS
// =====================================================

$selected_teacher_id = 0;
$selected_class_id = 0;
$selected_class_name = '';
$selected_teacher_name = '';

$students = false;


// =====================================================
// VIEW CLASS STUDENTS
// =====================================================

if (isset($_POST['view_class_students'])) {

    $selected_teacher_id = (int) $_POST['teacher_id'];
    $selected_class_id = (int) $_POST['class_id'];


    // Get teacher name
    $teacher_result = mysqli_query(
        $conn,
        "SELECT name
         FROM teachers
         WHERE id=$selected_teacher_id
         LIMIT 1"
    );

    if ($teacher_result && mysqli_num_rows($teacher_result)) {

        $teacher_row = mysqli_fetch_assoc($teacher_result);

        $selected_teacher_name = $teacher_row['name'];
    }


    // =================================================
    // SECURITY CHECK
    // Check whether this class is actually
    // assigned to this teacher
    // =================================================

    $class_check = mysqli_query(
        $conn,
        "SELECT 
            c.id,
            c.class_name
         FROM teachers_classes tc
         INNER JOIN classes c
            ON c.id = tc.class_id
         WHERE tc.teacher_id = $selected_teacher_id
         AND tc.class_id = $selected_class_id
         LIMIT 1"
    );


    if ($class_check && mysqli_num_rows($class_check)) {

        $class_row = mysqli_fetch_assoc($class_check);

        $selected_class_name = $class_row['class_name'];


        // =================================================
        // GET STUDENTS OF SELECTED CLASS
        // =================================================

        $students = mysqli_query(
            $conn,
            "SELECT
                id,
                name,
                email,
                phone,
                course,
                gender,
                age
             FROM students
             WHERE class_id = $selected_class_id
             ORDER BY name ASC"
        );

    } else {

        $notice = '<div class="alert alert-danger">
            This class is not assigned to this teacher.
        </div>';
    }
}


// =====================================================
// GET TEACHERS
// =====================================================

$teachers = mysqli_query(
    $conn,
    'SELECT 
        t.*,
        COUNT(s.id) AS student_count
     FROM teachers t
     LEFT JOIN students s
        ON s.teacher_id = t.id
     GROUP BY t.id
     ORDER BY t.id DESC'
);


app_header('Teachers', 'teachers');

?>


<div class="page-intro">

    <div>

        <h2>
            Teachers
        </h2>

        <p>
            Manage faculty, subjects and assigned students.
        </p>

    </div>


    <a
        class="btn btn-primary"
        href="add-teachers.php"
    >

        <i class="bi bi-person-plus me-1"></i>

        Add teacher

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
                            Teacher
                        </th>

                        <!-- NEW: Classes -->

                        <th>
                            Classes
                        </th>

                        <th>
                            Contact
                        </th>

                        <th>
                            Subject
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


                    <?php if (mysqli_num_rows($teachers)): ?>


                        <?php while ($t = mysqli_fetch_assoc($teachers)): ?>

                            <tr>


                                <!-- ================================= -->
                                <!-- Teacher -->
                                <!-- ================================= -->

                                <td class="fw-semibold">

                                    <?= e($t['name']) ?>

                                    <div class="small text-muted">

                                        <?= e($t['gender'] ?? '') ?>

                                    </div>

                                </td>


                                <!-- ================================= -->
                                <!-- Assigned Classes -->
                                <!-- ================================= -->

                                <td>

                                    <?php

                                    $teacher_id = (int) $t['id'];

                                    $teacher_classes = mysqli_query(
                                        $conn,
                                        "SELECT
                                            c.id,
                                            c.class_name
                                         FROM teachers_classes tc
                                         INNER JOIN classes c
                                            ON c.id = tc.class_id
                                         WHERE tc.teacher_id = $teacher_id
                                         ORDER BY c.class_name ASC"
                                    );

                                    ?>


                                    <?php if ($teacher_classes && mysqli_num_rows($teacher_classes)): ?>

                                        <form
                                            method="post"
                                            class="m-0"
                                        >

                                            <input
                                                type="hidden"
                                                name="teacher_id"
                                                value="<?= $teacher_id ?>"
                                            >


                                            <select
                                                name="class_id"
                                                class="form-select form-select-sm"
                                                onchange="if(this.value){ this.form.submit(); }"
                                            >

                                                <option value="">
                                                    Select Class
                                                </option>


                                                <?php while ($class = mysqli_fetch_assoc($teacher_classes)): ?>

                                                    <option
                                                        value="<?= $class['id'] ?>"
                                                        <?= (
                                                            $selected_teacher_id == $teacher_id &&
                                                            $selected_class_id == $class['id']
                                                        ) ? 'selected' : '' ?>
                                                    >

                                                        <?= e($class['class_name']) ?>

                                                    </option>

                                                <?php endwhile; ?>

                                            </select>


                                            <input
                                                type="hidden"
                                                name="view_class_students"
                                                value="1"
                                            >

                                        </form>

                                    <?php else: ?>

                                        <span class="text-muted small">
                                            No class assigned
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- ================================= -->
                                <!-- Contact -->
                                <!-- ================================= -->

                                <td>

                                    <?= e($t['email']) ?>

                                    <div class="small text-muted">

                                        <?= e($t['phone']) ?>

                                    </div>

                                </td>


                                <!-- ================================= -->
                                <!-- Subject -->
                                <!-- ================================= -->

                                <td>

                                    <?= e($t['subject'] ?? '—') ?>

                                </td>


                                <!-- ================================= -->
                                <!-- Students -->
                                <!-- ================================= -->

                                <td>

                                    <span class="badge badge-soft-success">

                                        <?= (int) $t['student_count'] ?>

                                    </span>

                                </td>


                                <!-- ================================= -->
                                <!-- Action -->
                                <!-- ================================= -->

                                <td class="text-end">


                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="edit-teachers.php?id=<?= $t['id'] ?>"
                                    >

                                        <i class="bi bi-pencil"></i>

                                    </a>


                                    <form
                                        method="post"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this teacher?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= $t['id'] ?>"
                                        >


                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            name="delete_teacher"
                                        >

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>


                                </td>


                            </tr>

                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td
                                colspan="6"
                                class="text-center py-5 text-muted"
                            >

                                No teachers found.

                            </td>

                        </tr>


                    <?php endif; ?>


                </tbody>

            </table>

        </div>

    </div>

</div>




<!-- ===================================================== -->
<!-- COMPACT PROFESSIONAL STUDENTS MODAL -->
<!-- ===================================================== -->

<?php if ($selected_class_id && $selected_teacher_id): ?>

    <div
        class="modal fade"
        id="classStudentsModal"
        tabindex="-1"
        aria-hidden="true"
    >

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div
                class="modal-content border-0 shadow-lg"
                style="
                    border-radius: 16px;
                    overflow: hidden;
                "
            >


                <!-- ================================================= -->
                <!-- HEADER -->
                <!-- ================================================= -->

                <div
                    class="modal-header border-0 px-4 py-3"
                    style="background: #f8f9fa;"
                >

                    <div class="d-flex align-items-center">

                        <div
                            class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-3 me-3"
                            style="width: 42px; height: 42px;"
                        >

                            <i class="bi bi-people-fill fs-5"></i>

                        </div>


                        <div>

                            <h5 class="modal-title fw-bold mb-0">

                                Class Students

                            </h5>

                            <small class="text-muted">

                                <?= e($selected_class_name) ?>

                            </small>

                        </div>

                    </div>


                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>


                <!-- ================================================= -->
                <!-- INFO BAR -->
                <!-- ================================================= -->

                <div class="px-4 pt-3">

                    <div
                        class="d-flex align-items-center justify-content-between border rounded-3 px-3 py-2"
                    >

                        <div class="d-flex align-items-center">

                            <i class="bi bi-person-badge text-primary me-2"></i>

                            <div>

                                <small class="text-muted d-block">
                                    Teacher
                                </small>

                                <span class="fw-semibold">

                                    <?= e($selected_teacher_name) ?>

                                </span>

                            </div>

                        </div>


                        <div class="text-end">

                            <?php

                            $class_student_count = 0;

                            if ($students) {
                                $class_student_count = mysqli_num_rows($students);
                            }

                            ?>


                            <small class="text-muted d-block">
                                Total Students
                            </small>

                            <span class="fw-bold text-primary">

                                <?= $class_student_count ?>

                            </span>

                        </div>

                    </div>

                </div>


                <!-- ================================================= -->
                <!-- BODY -->
                <!-- ================================================= -->

                <div class="modal-body px-4 py-3">


                    <?php if ($students && mysqli_num_rows($students)): ?>


                        <div
                            class="border rounded-3 overflow-hidden"
                            style="max-height: 350px;"
                        >

                            <div
                                class="table-responsive"
                                style="max-height: 350px; overflow-y: auto;"
                            >

                                <table
                                    class="table table-hover align-middle mb-0"
                                >


                                    <thead
                                        class="table-light"
                                        style="
                                            position: sticky;
                                            top: 0;
                                            z-index: 2;
                                        "
                                    >

                                        <tr>

                                            <th
                                                class="ps-3"
                                                style="width: 55px;"
                                            >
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
                                                Course
                                            </th>

                                        </tr>

                                    </thead>


                                    <tbody>

                                        <?php
                                        $student_number = 1;
                                        ?>


                                        <?php while ($student = mysqli_fetch_assoc($students)): ?>

                                            <tr>


                                                <!-- # -->

                                                <td class="ps-3 text-muted">

                                                    <?= $student_number++ ?>

                                                </td>


                                                <!-- Student -->

                                                <td>

                                                    <div class="d-flex align-items-center">


                                                        <div
                                                            class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center me-2"
                                                            style="
                                                                width: 34px;
                                                                height: 34px;
                                                            "
                                                        >

                                                            <i class="bi bi-person"></i>

                                                        </div>


                                                        <div>

                                                            <div class="fw-semibold">

                                                                <?= e($student['name']) ?>

                                                            </div>

                                                            <small class="text-muted">

                                                                <?= e($student['gender'] ?? '') ?>

                                                            </small>

                                                        </div>

                                                    </div>

                                                </td>


                                                <!-- Email -->

                                                <td class="small">

                                                    <?= e($student['email'] ?? '—') ?>

                                                </td>


                                                <!-- Phone -->

                                                <td class="small">

                                                    <?= e($student['phone'] ?? '—') ?>

                                                </td>


                                                <!-- Course -->

                                                <td>

                                                    <?php if (!empty($student['course'])): ?>

                                                        <span
                                                            class="badge bg-light text-dark border fw-normal"
                                                        >

                                                            <?= e($student['course']) ?>

                                                        </span>

                                                    <?php else: ?>

                                                        <span class="text-muted">
                                                            —
                                                        </span>

                                                    <?php endif; ?>

                                                </td>


                                            </tr>

                                        <?php endwhile; ?>


                                    </tbody>

                                </table>

                            </div>

                        </div>


                    <?php else: ?>


                        <!-- EMPTY STATE -->

                        <div class="text-center py-4">

                            <div
                                class="d-inline-flex align-items-center justify-content-center bg-light rounded-circle mb-2"
                                style="
                                    width: 55px;
                                    height: 55px;
                                "
                            >

                                <i class="bi bi-people text-muted fs-4"></i>

                            </div>


                            <h6 class="fw-semibold mb-1">

                                No Students Found

                            </h6>


                            <small class="text-muted">

                                No students are assigned to this class.

                            </small>

                        </div>


                    <?php endif; ?>


                </div>


                <!-- ================================================= -->
                <!-- FOOTER -->
                <!-- ================================================= -->

                <div
                    class="modal-footer border-0 px-4 py-3"
                    style="background: #f8f9fa;"
                >

                    <small class="text-muted me-auto">

                        <i class="bi bi-mortarboard me-1"></i>

                        <?= e($selected_class_name) ?>

                    </small>


                    <button
                        type="button"
                        class="btn btn-secondary btn-sm px-3"
                        data-bs-dismiss="modal"
                    >

                        Close

                    </button>

                </div>


            </div>

        </div>

    </div>


    <!-- ================================================= -->
    <!-- AUTO OPEN MODAL -->
    <!-- ================================================= -->

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const modalElement =
                document.getElementById('classStudentsModal');

            if (modalElement) {

                const classModal =
                    new bootstrap.Modal(modalElement);

                classModal.show();

            }

        });

    </script>

<?php endif; ?>


<?php

app_footer();

?>
