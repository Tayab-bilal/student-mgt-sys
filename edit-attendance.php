<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$notice = '';


// ================= GET ATTENDANCE ID =================

if (!isset($_GET['id'])) {
    header('Location: attendance.php');
    exit();
}

$id = (int) $_GET['id'];


// ================= CHECK ATTENDANCE TABLE =================

$ready = table_exists($conn, 'attendance');

if (!$ready) {
    header('Location: attendance.php');
    exit();
}


// ================= GET ATTENDANCE RECORD =================

$result = mysqli_query(
    $conn,
    "SELECT *
     FROM attendance
     WHERE id=$id
     LIMIT 1"
);


if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: attendance.php');
    exit();
}


$attendance = mysqli_fetch_assoc($result);


// ================= UPDATE ATTENDANCE =================

if (isset($_POST['update_attendance'])) {

    $student = (int) $_POST['student_id'];

    $date = mysqli_real_escape_string(
        $conn,
        $_POST['attendance_date']
    );

    $status = mysqli_real_escape_string(
        $conn,
        $_POST['status']
    );

    $remarks = mysqli_real_escape_string(
        $conn,
        $_POST['remarks']
    );


    $sql = "
        UPDATE attendance
        SET
            student_id=$student,
            attendance_date='$date',
            status='$status',
            remarks='$remarks'
        WHERE id=$id
    ";


    if (mysqli_query($conn, $sql)) {

        header('Location: attendance.php');
        exit();

    } else {

        $notice = '
            <div class="alert alert-danger">
                Could not update attendance.
            </div>
        ';
    }
}


// ================= STUDENTS =================

$students = mysqli_query(
    $conn,
    'SELECT id,name
     FROM students
     ORDER BY name'
);


// ================= PAGE HEADER =================

app_header('Edit Attendance', 'attendance');

?>


<div class="page-intro">

    <div>

        <h2>Edit attendance</h2>

        <p>
            Update the attendance record for this student.
        </p>

    </div>


    <a
        href="attendance.php"
        class="btn btn-light"
    >
        <i class="bi bi-arrow-left me-1"></i>
        Back to attendance
    </a>

</div>


<?= $notice ?>


<div class="row g-4">


    <!-- Edit Attendance -->

    <div class="col-lg-8">

        <div class="card">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Attendance details
                </h5>


                <form method="post">


                    <!-- Student -->

                    <div class="mb-3">

                        <label class="form-label">
                            Student
                        </label>

                        <select
                            class="form-select"
                            name="student_id"
                            required
                        >

                            <option value="">
                                Select student
                            </option>


                            <?php while ($s = mysqli_fetch_assoc($students)): ?>

                                <option
                                    value="<?= $s['id'] ?>"
                                    <?= $attendance['student_id'] == $s['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($s['name']) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- Date -->

                    <div class="mb-3">

                        <label class="form-label">
                            Date
                        </label>

                        <input
                            class="form-control"
                            type="date"
                            name="attendance_date"
                            value="<?= e($attendance['attendance_date']) ?>"
                            required
                        >

                    </div>


                    <!-- Status -->

                    <div class="mb-3">

                        <label class="form-label">
                            Status
                        </label>

                        <select
                            class="form-select"
                            name="status"
                            required
                        >

                            <option
                                value="Present"
                                <?= $attendance['status'] === 'Present'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Present
                            </option>


                            <option
                                value="Absent"
                                <?= $attendance['status'] === 'Absent'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Absent
                            </option>


                            <option
                                value="Late"
                                <?= $attendance['status'] === 'Late'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Late
                            </option>

                        </select>

                    </div>


                    <!-- Notes -->

                    <div class="mb-4">

                        <label class="form-label">
                            Notes
                        </label>

                        <input
                            class="form-control"
                            name="remarks"
                            value="<?= e($attendance['remarks']) ?>"
                        >

                    </div>


                    <!-- Buttons -->

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                            name="update_attendance"
                        >
                            <i class="bi bi-check-lg me-1"></i>
                            Update attendance
                        </button>


                        <a
                            href="attendance.php"
                            class="btn btn-light"
                        >
                            Cancel
                        </a>

                    </div>


                </form>

            </div>

        </div>

    </div>


    <!-- Information -->

    <div class="col-lg-4">

        <div class="card h-100">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    Attendance information
                </h5>


                <p class="text-muted mb-4">
                    Update the student's attendance information
                    and save the changes.
                </p>


                <div class="mb-3">

                    <div class="text-muted small">
                        Current status
                    </div>

                    <div class="mt-1">

                        <span
                            class="badge
                            <?= $attendance['status'] === 'Present'
                                ? 'badge-soft-success'
                                : 'badge-soft-warning' ?>"
                        >
                            <?= e($attendance['status']) ?>
                        </span>

                    </div>

                </div>


                <div>

                    <div class="text-muted small">
                        Attendance date
                    </div>

                    <div class="fw-semibold mt-1">
                        <?= e($attendance['attendance_date']) ?>
                    </div>

                </div>

            </div>

        </div>

    </div>


</div>


<?php

app_footer();

?>
