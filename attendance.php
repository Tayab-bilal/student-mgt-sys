<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$notice = '';

$ready = table_exists($conn, 'attendance');


// =====================================================
// SAVE CLASS ATTENDANCE
// =====================================================

if ($ready && isset($_POST['save_class_attendance'])) {

    $class_id = (int) $_POST['class_id'];

    $attendance_date = mysqli_real_escape_string(
        $conn,
        $_POST['attendance_date']
    );

    $statuses = $_POST['status'] ?? [];

    $remarks = $_POST['remarks'] ?? [];


    if ($class_id <= 0 || empty($statuses)) {

        $notice = '
            <div class="alert alert-danger">
                Please select a class and mark attendance.
            </div>
        ';

    } else {

        $success = true;

        mysqli_begin_transaction($conn);


        foreach ($statuses as $student_id => $status) {

            $student_id = (int) $student_id;

            $status = mysqli_real_escape_string(
                $conn,
                $status
            );


            $student_remark = '';

            if (isset($remarks[$student_id])) {

                $student_remark = mysqli_real_escape_string(
                    $conn,
                    $remarks[$student_id]
                );
            }


            $sql = "
                INSERT INTO attendance(
                    student_id,
                    attendance_date,
                    status,
                    remarks
                )

                VALUES(
                    $student_id,
                    '$attendance_date',
                    '$status',
                    '$student_remark'
                )

                ON DUPLICATE KEY UPDATE

                    status='$status',
                    remarks='$student_remark'
            ";


            if (!mysqli_query($conn, $sql)) {

                $success = false;

                break;
            }
        }


        if ($success) {

            mysqli_commit($conn);

            $notice = '
                <div class="alert alert-success">
                    Class attendance saved successfully.
                </div>
            ';

        } else {

            mysqli_rollback($conn);

            $notice = '
                <div class="alert alert-danger">
                    Could not save class attendance.
                </div>
            ';
        }
    }
}


// =====================================================
// DELETE ATTENDANCE
// =====================================================

if ($ready && isset($_GET['delete'])) {

    $delete_id = (int) $_GET['delete'];


    $sql = "
        DELETE FROM attendance
        WHERE id=$delete_id
    ";


    if (mysqli_query($conn, $sql)) {

        $notice = '
            <div class="alert alert-success">
                Attendance deleted successfully.
            </div>
        ';

    } else {

        $notice = '
            <div class="alert alert-danger">
                Could not delete attendance.
            </div>
        ';
    }
}


// =====================================================
// GET ALL CLASSES
// =====================================================

$classes = mysqli_query(
    $conn,
    "
    SELECT id, class_name
    FROM classes
    ORDER BY class_name
    "
);


// =====================================================
// SELECTED CLASS
// =====================================================

$selected_class = isset($_GET['class_id'])
    ? (int) $_GET['class_id']
    : (
        isset($_POST['class_id'])
        ? (int) $_POST['class_id']
        : 0
    );


// =====================================================
// GET STUDENTS OF SELECTED CLASS
// =====================================================

$students = false;

if ($selected_class > 0) {

    $students = mysqli_query(
        $conn,
        "
        SELECT id, name
        FROM students
        WHERE class_id=$selected_class
        ORDER BY name
        "
    );
}


// =====================================================
// RECENT ATTENDANCE
// =====================================================

$records = $ready
    ? mysqli_query(
        $conn,
        "
        SELECT
            a.id,
            a.student_id,
            a.attendance_date,
            a.status,
            a.remarks,

            s.name AS student_name,

            c.class_name AS class_name

        FROM attendance a

        INNER JOIN students s
            ON s.id = a.student_id

        LEFT JOIN classes c
            ON c.id = s.class_id

        ORDER BY
            a.attendance_date DESC,
            a.id DESC

        LIMIT 25
        "
    )
    : false;


app_header('Attendance', 'attendance');

?>


<div class="page-intro">

    <div>

        <h2>Daily Attendance</h2>

        <p>
            Select a class and mark attendance for all students.
        </p>

    </div>

</div>


<?= $notice ?>


<?php if (!$ready): ?>


    <div class="alert alert-warning">

        Import
        <strong>database/school_modules.sql</strong>
        to activate this module.

    </div>


<?php else: ?>


    <!-- ================================================= -->
    <!-- SELECT CLASS -->
    <!-- ================================================= -->

    <div class="card mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                Select Class
            </h5>


            <form method="get">

                <div class="row g-3 align-items-end">

                    <div class="col-md-6">

                        <label class="form-label">
                            Class
                        </label>


                        <select
                            class="form-select"
                            name="class_id"
                            onchange="this.form.submit()"
                            required>

                            <option value="">
                                Select class
                            </option>


                            <?php while ($class = mysqli_fetch_assoc($classes)): ?>

                                <option
                                    value="<?= $class['id'] ?>"
                                    <?= $selected_class == $class['id'] ? 'selected' : '' ?>>

                                    <?= e($class['class_name']) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <?php if ($selected_class > 0): ?>

                        <div class="col-md-6">

                            <div class="alert alert-info mb-0">

                                <i class="bi bi-info-circle me-1"></i>

                                Students of the selected class are shown below.

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>


    <?php if ($selected_class > 0): ?>


        <!-- ================================================= -->
        <!-- CLASS ATTENDANCE -->
        <!-- ================================================= -->

        <div class="card mb-4">

            <div class="card-body p-4">

                <div class="d-flex justify-content-between align-items-center mb-4">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Mark Attendance
                        </h5>

                        <p class="text-muted mb-0">
                            All students are Present by default.
                        </p>

                    </div>


                    <span class="badge badge-soft-success">

                        <?= $students ? mysqli_num_rows($students) : 0 ?>
                        Students

                    </span>

                </div>


                <?php if ($students && mysqli_num_rows($students) > 0): ?>


                    <form method="post">

                        <input
                            type="hidden"
                            name="class_id"
                            value="<?= $selected_class ?>">


                        <!-- DATE -->

                        <div class="row mb-4">

                            <div class="col-md-4">

                                <label class="form-label fw-semibold">
                                    Attendance Date
                                </label>

                                <input
                                    type="date"
                                    class="form-control"
                                    name="attendance_date"
                                    value="<?= date('Y-m-d') ?>"
                                    required>

                            </div>

                        </div>


                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th style="width: 60px;">
                                            #
                                        </th>

                                        <th>
                                            Student
                                        </th>

                                        <th style="width: 180px;">
                                            Status
                                        </th>

                                        <th>
                                            Remarks
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <?php

                                    $counter = 1;

                                    while ($student = mysqli_fetch_assoc($students)):

                                    ?>

                                        <tr>


                                            <!-- NUMBER -->

                                            <td>

                                                <?= $counter++ ?>

                                            </td>


                                            <!-- STUDENT -->

                                            <td>

                                                <div class="d-flex align-items-center">

                                                    <div
                                                        class="rounded-circle bg-light d-flex align-items-center justify-content-center me-2"
                                                        style="width:40px;height:40px;">

                                                        <i class="bi bi-person text-muted"></i>

                                                    </div>


                                                    <div>

                                                        <div class="fw-semibold">

                                                            <?= e($student['name']) ?>

                                                        </div>

                                                        <small class="text-muted">

                                                            ID:
                                                            <?= $student['id'] ?>

                                                        </small>

                                                    </div>

                                                </div>

                                            </td>


                                            <!-- STATUS -->

                                            <td>

                                                <select
                                                    class="form-select"
                                                    name="status[<?= $student['id'] ?>]">

                                                    <option
                                                        value="Present"
                                                        selected>

                                                        Present

                                                    </option>

                                                    <option value="Absent">

                                                        Absent

                                                    </option>

                                                    <option value="Late">

                                                        Late

                                                    </option>

                                                </select>

                                            </td>


                                            <!-- REMARKS -->

                                            <td>

                                                <input
                                                    type="text"
                                                    class="form-control"
                                                    name="remarks[<?= $student['id'] ?>]"
                                                    placeholder="Optional">

                                            </td>

                                        </tr>


                                    <?php endwhile; ?>

                                </tbody>

                            </table>

                        </div>


                        <div class="d-flex justify-content-end mt-4">

                            <button
                                type="submit"
                                name="save_class_attendance"
                                class="btn btn-primary">

                                <i class="bi bi-check2-circle me-1"></i>

                                Save Attendance

                            </button>

                        </div>

                    </form>


                <?php else: ?>


                    <div class="text-center py-5 text-muted">

                        <i class="bi bi-people fs-1 d-block mb-3"></i>

                        <h5>
                            No students found
                        </h5>

                        <p class="mb-0">
                            There are no students assigned to this class.
                        </p>

                    </div>


                <?php endif; ?>

            </div>

        </div>


    <?php endif; ?>


    <!-- ================================================= -->
    <!-- RECENT ATTENDANCE -->
    <!-- ================================================= -->

    <div class="card">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                Recent Attendance
            </h5>


            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>
                                Date
                            </th>

                            <th>
                                Class
                            </th>

                            <th>
                                Student
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Notes
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if ($records && mysqli_num_rows($records) > 0): ?>


                            <?php while ($r = mysqli_fetch_assoc($records)): ?>


                                <?php

                                $status = trim($r['status'] ?? '');

                                if ($status === 'Absent') {

                                    $status_class = 'badge-soft-danger';

                                } elseif ($status === 'Late') {

                                    $status_class = 'badge-soft-warning';

                                } else {

                                    $status = 'Present';

                                    $status_class = 'badge-soft-success';
                                }

                                ?>


                                <tr>


                                    <!-- DATE -->

                                    <td>

                                        <?= e($r['attendance_date']) ?>

                                    </td>


                                    <!-- CLASS -->

                                    <td>

                                        <?php if (!empty($r['class_name'])): ?>

                                            <span
                                                class="badge badge-soft-primary"
                                                style="
                                                    color: #1044d4 !important;
                                                    background-color: #dbeafe !important;
                                                ">

                                                <?= e($r['class_name']) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">

                                                No class assigned

                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- STUDENT -->

                                    <td class="fw-semibold">

                                        <?= e($r['student_name']) ?>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <span
                                            class="badge"
                                            style="
                                                <?php if ($status === 'Present'): ?>

                                                    color: #087443;
                                                    background-color: #dcfce7;

                                                <?php elseif ($status === 'Absent'): ?>

                                                    color: #b91c1c;
                                                    background-color: #fee2e2;

                                                <?php elseif ($status === 'Late'): ?>

                                                    color: #9a6200;
                                                    background-color: #fef3c7;

                                                <?php endif; ?>

                                                font-weight: 600;
                                                padding: 6px 10px;
                                                border-radius: 6px;
                                            ">

                                            <?= e($status) ?>

                                        </span>

                                    </td>


                                    <!-- NOTES -->

                                    <td>

                                        <?= !empty($r['remarks'])
                                            ? e($r['remarks'])
                                            : '<span class="text-muted">—</span>' ?>

                                    </td>


                                    <!-- ACTION -->

                                    <td>

                                        <a
                                            href="edit-attendance.php?id=<?= $r['id'] ?>"
                                            class="btn btn-sm btn-outline-primary">

                                            <i class="bi bi-pencil"></i>

                                        </a>


                                        <a
                                            href="attendance.php?delete=<?= $r['id'] ?>"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Are you sure you want to delete this attendance record?')">

                                            <i class="bi bi-trash"></i>

                                        </a>

                                    </td>

                                </tr>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <tr>

                                <td
                                    colspan="6"
                                    class="text-center py-5 text-muted">

                                    No attendance records found.

                                </td>

                            </tr>


                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


<?php endif; ?>


<?php

app_footer();

?>
