<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$notice = '';

$ready = table_exists($conn, 'grades');


// =====================================================
// DELETE GRADE
// =====================================================

if ($ready && isset($_GET['delete'])) {

    $delete_id = (int) $_GET['delete'];

    $sql = "DELETE FROM grades WHERE id=$delete_id";

    if (mysqli_query($conn, $sql)) {

        $notice = '<div class="alert alert-success">
            Grade deleted successfully.
        </div>';

    } else {

        $notice = '<div class="alert alert-danger">
            Could not delete grade.
        </div>';
    }
}


// =====================================================
// GET ALL CLASSES
// =====================================================

$classes = mysqli_query(
    $conn,
    "
    SELECT
        id,
        class_name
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
        SELECT
            id,
            name
        FROM students
        WHERE class_id=$selected_class
        ORDER BY name
        "
    );
}


// =====================================================
// SAVE GRADE
// =====================================================

if ($ready && isset($_POST['save_grade'])) {

    $student = (int) ($_POST['student_id'] ?? 0);

    $subject = mysqli_real_escape_string(
        $conn,
        $_POST['subject'] ?? ''
    );

    $assessment = mysqli_real_escape_string(
        $conn,
        $_POST['assessment'] ?? ''
    );

    $total = (float) ($_POST['total_marks'] ?? 0);

    $obtained = (float) ($_POST['obtained_marks'] ?? 0);

    $term = mysqli_real_escape_string(
        $conn,
        $_POST['term'] ?? ''
    );


    if ($student <= 0) {

        $notice = '<div class="alert alert-danger">
            Please select a student.
        </div>';

    } elseif ($total <= 0) {

        $notice = '<div class="alert alert-danger">
            Total marks must be greater than 0.
        </div>';

    } elseif ($obtained < 0) {

        $notice = '<div class="alert alert-danger">
            Obtained marks cannot be negative.
        </div>';

    } elseif ($obtained > $total) {

        $notice = '<div class="alert alert-danger">
            Obtained marks cannot exceed total marks.
        </div>';

    } else {

        $sql = "
            INSERT INTO grades (
                student_id,
                subject,
                assessment,
                total_marks,
                obtained_marks,
                term
            )
            VALUES (
                $student,
                '$subject',
                '$assessment',
                $total,
                $obtained,
                '$term'
            )
        ";

        if (mysqli_query($conn, $sql)) {

            $notice = '<div class="alert alert-success">
                Grade recorded successfully.
            </div>';

        } else {

            $notice = '<div class="alert alert-danger">
                Could not save grade.
            </div>';
        }
    }
}


// =====================================================
// GET RECENT GRADES
// =====================================================

$grades = $ready
    ? mysqli_query(
        $conn,
        "
        SELECT
            g.*,
            s.name AS student_name,
            c.class_name AS class_name

        FROM grades g

        INNER JOIN students s
            ON s.id = g.student_id

        LEFT JOIN classes c
            ON c.id = s.class_id

        ORDER BY
            g.id DESC

        LIMIT 25
        "
    )
    : false;


app_header('Grades & Results', 'grades');

?>


<div class="page-intro">

    <div>

        <h2>Grades & Results</h2>

        <p>
            Manage student assessments and academic results.
        </p>

    </div>

</div>


<?= $notice ?>


<!-- =====================================================
     SELECT CLASS
====================================================== -->

<div class="card mb-4">

    <div class="card-body p-4">

        <h5 class="fw-bold mb-3">
            Select Class
        </h5>

        <form method="get">

            <div class="row align-items-end">

                <div class="col-md-6">

    <label class="form-label">
        Class
    </label>

    <select
        class="form-select"
        name="class_id"
        onchange="this.form.submit()"
        required
    >

        <option value="">
            Select class
        </option>


        <?php if ($classes): ?>

            <?php while ($class = mysqli_fetch_assoc($classes)): ?>

                <option
                    value="<?= $class['id'] ?>"
                    <?= $selected_class == $class['id'] ? 'selected' : '' ?>
                >

                    <?= e($class['class_name']) ?>

                </option>

            <?php endwhile; ?>

        <?php endif; ?>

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


<!-- =====================================================
     MARK GRADE
====================================================== -->

<?php if ($selected_class > 0): ?>


    <div class="card mb-4">

        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>

                    <h5 class="fw-bold mb-1">
                        Mark Grade
                    </h5>

                    <p class="text-muted mb-0">
                        Enter assessment details for students of this class.
                    </p>

                </div>

            </div>


            <?php if ($students && mysqli_num_rows($students) > 0): ?>


                <form method="post">

                    <input
                        type="hidden"
                        name="class_id"
                        value="<?= $selected_class ?>"
                    >


                    <!-- STUDENT -->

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


                            <?php while ($student = mysqli_fetch_assoc($students)): ?>

                                <option value="<?= $student['id'] ?>">

                                    <?= e($student['name']) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <div class="row">


                        <!-- SUBJECT -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Subject
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="subject"
                                placeholder="e.g. Mathematics"
                                required
                            >

                        </div>


                        <!-- ASSESSMENT -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Assessment
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="assessment"
                                placeholder="e.g. Mid Term Exam"
                                required
                            >

                        </div>


                    </div>


                    <div class="row">


                        <!-- TOTAL MARKS -->

                        <div class="col-md-4 mb-3">

                            <label class="form-label">
                                Total Marks
                            </label>

                            <input
                                type="number"
                                class="form-control"
                                name="total_marks"
                                min="1"
                                step="0.01"
                                placeholder="100"
                                required
                            >

                        </div>


                        <!-- OBTAINED MARKS -->

                        <div class="col-md-4 mb-3">

                            <label class="form-label">
                                Obtained Marks
                            </label>

                            <input
                                type="number"
                                class="form-control"
                                name="obtained_marks"
                                min="0"
                                step="0.01"
                                placeholder="85"
                                required
                            >

                        </div>


                        <!-- TERM -->

                        <div class="col-md-4 mb-3">

                            <label class="form-label">
                                Term
                            </label>

                            <select
                                class="form-select"
                                name="term"
                                required
                            >

                                <option value="">
                                    Select term
                                </option>

                                <option value="Mid Term">
                                    Mid Term
                                </option>

                                <option value="Final Term">
                                    Final Term
                                </option>

                                <option value="First Term">
                                    First Term
                                </option>

                                <option value="Second Term">
                                    Second Term
                                </option>

                            </select>

                        </div>


                    </div>


                    <!-- SAVE -->

                    <button
                        type="submit"
                        name="save_grade"
                        class="btn btn-primary"
                    >

                        <i class="bi bi-check2-circle me-1"></i>

                        Save Grade

                    </button>


                </form>


            <?php else: ?>


                <div class="alert alert-warning mb-0">

                    <i class="bi bi-exclamation-circle me-1"></i>

                    No students found in this class.

                </div>


            <?php endif; ?>


        </div>

    </div>


<?php endif; ?>


<!-- =====================================================
     RECENT GRADES
====================================================== -->

<div class="card">

    <div class="card-body p-0">


        <div class="p-4 border-bottom">

            <h5 class="fw-bold mb-1">
                Recent Grades
            </h5>

            <p class="text-muted mb-0">
                Recently recorded student grades.
            </p>

        </div>


        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                       

                        <th>
                            Class
                        </th>

                        <th>
                            Student
                        </th>

                        <th>
                            Subject
                        </th>

                        <th>
                            Assessment
                        </th>

                        <th>
                            Score
                        </th>

                        <th>
                            Grade
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>


                    <?php if ($grades && mysqli_num_rows($grades) > 0): ?>


                        <?php while ($g = mysqli_fetch_assoc($grades)): ?>


                            <?php

                            $total_marks = (float) $g['total_marks'];

                            $obtained_marks = (float) $g['obtained_marks'];

                            $percentage = $total_marks > 0
                                ? ($obtained_marks / $total_marks) * 100
                                : 0;


                            if ($percentage >= 80) {

                                $grade = 'A';

                                $grade_class = 'badge-soft-success';

                            } elseif ($percentage >= 70) {

                                $grade = 'B';

                                $grade_class = 'badge-soft-primary';

                            } elseif ($percentage >= 60) {

                                $grade = 'C';

                                $grade_class = 'badge-soft-warning';

                            } elseif ($percentage >= 50) {

                                $grade = 'D';

                                $grade_class = 'badge-soft-warning';

                            } else {

                                $grade = 'F';

                                $grade_class = 'badge-soft-danger';
                            }

                            ?>


                            <tr>


                              


                                <!-- CLASS -->

                                <td>

    <?php if (!empty($g['class_name'])): ?>

        <span
            class="badge badge-soft-primary"
            style="
                color: #1044d4 !important;
                background-color: #dbeafe !important;
            "
        >

            <?= e($g['class_name']) ?>

        </span>

    <?php else: ?>

        <span class="text-muted">
            No class assigned
        </span>

    <?php endif; ?>

</td>

                                <!-- STUDENT -->

                                <td>

                                    <span class="fw-semibold">

                                        <?= e($g['student_name']) ?>

                                    </span>

                                </td>


                                <!-- SUBJECT -->

                                <td>

                                    <?= e($g['subject']) ?>

                                </td>


                                <!-- ASSESSMENT -->

                                <td>

                                    <?= e($g['assessment']) ?>

                                </td>


                                <!-- SCORE -->

                                <td>

                                    <span class="fw-semibold">

                                        <?= e($obtained_marks) ?>

                                        /

                                        <?= e($total_marks) ?>

                                    </span>

                                    <small class="text-muted">

                                        (<?= number_format($percentage, 1) ?>%)

                                    </small>

                                </td>


                                <!-- GRADE -->

                                <td>

                                    <span class="badge <?= $grade_class ?>">

                                        <?= e($grade) ?>

                                    </span>

                                </td>


                                <!-- ACTION -->

                                <td>

                                    <a
                                        href="grades.php?delete=<?= $g['id'] ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Are you sure you want to delete this grade?');"
                                    >

                                        <i class="bi bi-trash"></i>

                                    </a>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td
                                colspan="8"
                                class="text-center text-muted py-5"
                            >

                                <i class="bi bi-bar-chart fs-2 d-block mb-2"></i>

                                No grades recorded yet.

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
