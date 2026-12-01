<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$notice = '';


// ================= GET GRADE ID =================

if (!isset($_GET['id'])) {

    header('Location: grades.php');
    exit();

}

$id = (int) $_GET['id'];


// ================= CHECK GRADES TABLE =================

$ready = table_exists($conn, 'grades');

if (!$ready) {

    header('Location: grades.php');
    exit();

}


// ================= GET GRADE RECORD =================

$result = mysqli_query(
    $conn,
    "SELECT *
     FROM grades
     WHERE id=$id
     LIMIT 1"
);


if (!$result || mysqli_num_rows($result) === 0) {

    header('Location: grades.php');
    exit();

}


$grade = mysqli_fetch_assoc($result);


// ================= UPDATE GRADE =================

if (isset($_POST['update_grade'])) {

    $student = (int) $_POST['student_id'];

    $subject = mysqli_real_escape_string(
        $conn,
        $_POST['subject']
    );

    $assessment = mysqli_real_escape_string(
        $conn,
        $_POST['assessment']
    );

    $total = (float) $_POST['total_marks'];

    $obtained = (float) $_POST['obtained_marks'];

    $term = mysqli_real_escape_string(
        $conn,
        $_POST['term']
    );


    // Check marks

    if ($obtained > $total) {

        $notice = '
            <div class="alert alert-danger">
                Obtained marks cannot exceed total marks.
            </div>
        ';

    } elseif ($total <= 0) {

        $notice = '
            <div class="alert alert-danger">
                Total marks must be greater than zero.
            </div>
        ';

    } else {


        // Update query

        $sql = "
            UPDATE grades
            SET
                student_id=$student,
                subject='$subject',
                assessment='$assessment',
                total_marks=$total,
                obtained_marks=$obtained,
                term='$term'
            WHERE id=$id
        ";


        if (mysqli_query($conn, $sql)) {

            header('Location: grades.php');
            exit();

        } else {

            $notice = '
                <div class="alert alert-danger">
                    Could not update grade.
                </div>
            ';
        }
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

app_header('Edit Grade', 'grades');

?>


<div class="page-intro">

    <div>

        <h2>
            Edit grade
        </h2>

        <p>
            Update the assessment and academic record for this student.
        </p>

    </div>


    <a
        href="grades.php"
        class="btn btn-light"
    >
        <i class="bi bi-arrow-left me-1"></i>
        Back to grades
    </a>

</div>


<?= $notice ?>


<div class="row g-4">


    <!-- Edit Grade -->

    <div class="col-lg-8">

        <div class="card">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Assessment details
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
                                    <?= $grade['student_id'] == $s['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($s['name']) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- Subject -->

                    <div class="mb-3">

                        <label class="form-label">
                            Subject
                        </label>

                        <input
                            class="form-control"
                            name="subject"
                            value="<?= e($grade['subject']) ?>"
                            placeholder="e.g. Mathematics"
                            required
                        >

                    </div>


                    <!-- Assessment -->

                    <div class="mb-3">

                        <label class="form-label">
                            Assessment
                        </label>

                        <input
                            class="form-control"
                            name="assessment"
                            value="<?= e($grade['assessment']) ?>"
                            placeholder="e.g. Midterm exam"
                            required
                        >

                    </div>


                    <!-- Total and Obtained -->

                    <div class="row g-2">

                        <div class="col-6">

                            <label class="form-label">
                                Total
                            </label>

                            <input
                                class="form-control"
                                type="number"
                                min="1"
                                step="0.01"
                                name="total_marks"
                                value="<?= e($grade['total_marks']) ?>"
                                required
                            >

                        </div>


                        <div class="col-6">

                            <label class="form-label">
                                Obtained
                            </label>

                            <input
                                class="form-control"
                                type="number"
                                min="0"
                                step="0.01"
                                name="obtained_marks"
                                value="<?= e($grade['obtained_marks']) ?>"
                                required
                            >

                        </div>

                    </div>


                    <!-- Term -->

                    <div class="mt-3">

                        <label class="form-label">
                            Term
                        </label>

                        <input
                            class="form-control"
                            name="term"
                            value="<?= e($grade['term']) ?>"
                            placeholder="Term 1"
                            required
                        >

                    </div>


                    <!-- Buttons -->

                    <div class="d-flex gap-2 mt-4">

                        <button
                            type="submit"
                            class="btn btn-primary"
                            name="update_grade"
                        >
                            <i class="bi bi-check-lg me-1"></i>
                            Update grade
                        </button>


                        <a
                            href="grades.php"
                            class="btn btn-light"
                        >
                            Cancel
                        </a>

                    </div>


                </form>

            </div>

        </div>

    </div>


    <!-- Grade Information -->

    <div class="col-lg-4">

        <div class="card h-100">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    Grade information
                </h5>


                <p class="text-muted mb-4">
                    Review and update the student's assessment
                    information.
                </p>


                <div class="mb-3">

                    <div class="text-muted small">
                        Current score
                    </div>

                    <div class="fw-semibold mt-1">

                        <?= e($grade['obtained_marks']) ?>
                        /
                        <?= e($grade['total_marks']) ?>

                    </div>

                </div>


                <div class="mb-3">

                    <div class="text-muted small">
                        Percentage
                    </div>

                    <div class="fw-semibold mt-1">

                        <?php

                        $percentage = $grade['total_marks']
                            ? (
                                $grade['obtained_marks'] /
                                $grade['total_marks']
                            ) * 100
                            : 0;

                        ?>

                        <?= number_format($percentage, 1) ?>%

                    </div>

                </div>


                <div>

                    <div class="text-muted small">
                        Term
                    </div>

                    <div class="fw-semibold mt-1">
                        <?= e($grade['term']) ?>
                    </div>

                </div>

            </div>

        </div>

    </div>


</div>


<?php

app_footer();

?>

