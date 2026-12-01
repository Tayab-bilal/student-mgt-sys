<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();


$notice = '';

$ready = table_exists($conn, 'fee_payments');


// =====================================================
// DELETE FEE PAYMENT
// =====================================================

if ($ready && isset($_GET['delete'])) {

    $delete_id = (int) $_GET['delete'];

    $sql = "DELETE FROM fee_payments WHERE id=$delete_id";

    if (mysqli_query($conn, $sql)) {

        $notice = '
            <div class="alert alert-success">
                Fee payment deleted successfully.
            </div>
        ';
    } else {

        $notice = '
            <div class="alert alert-danger">
                Could not delete fee payment.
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
// SAVE FEE PAYMENT
// =====================================================

if ($ready && isset($_POST['save_fee'])) {

    $student = (int) ($_POST['student_id'] ?? 0);

    $month = mysqli_real_escape_string(
        $conn,
        $_POST['fee_month'] ?? ''
    );

    $due = (float) ($_POST['amount_due'] ?? 0);

    $paid = (float) ($_POST['amount_paid'] ?? 0);

    $date = $_POST['paid_on'] ?? '';

    $method = mysqli_real_escape_string(
        $conn,
        $_POST['payment_method'] ?? ''
    );

    $remarks = mysqli_real_escape_string(
        $conn,
        $_POST['remarks'] ?? ''
    );


    if ($student <= 0) {

        $notice = '
            <div class="alert alert-danger">
                Please select a student.
            </div>
        ';
    } elseif ($due < 0) {

        $notice = '
            <div class="alert alert-danger">
                Amount due cannot be negative.
            </div>
        ';
    } elseif ($paid < 0) {

        $notice = '
            <div class="alert alert-danger">
                Amount paid cannot be negative.
            </div>
        ';
    } elseif ($paid > $due) {

        $notice = '
            <div class="alert alert-danger">
                Amount paid cannot exceed amount due.
            </div>
        ';
    } else {


        $paid_on_sql = $date
            ? "'" . mysqli_real_escape_string($conn, $date) . "'"
            : 'NULL';


        $sql = "
            INSERT INTO fee_payments (
                student_id,
                fee_month,
                amount_due,
                amount_paid,
                paid_on,
                payment_method,
                remarks
            )
            VALUES (
                $student,
                '$month',
                $due,
                $paid,
                $paid_on_sql,
                '$method',
                '$remarks'
            )
        ";


        if (mysqli_query($conn, $sql)) {

            $notice = '
                <div class="alert alert-success">
                    Fee payment saved successfully.
                </div>
            ';
        } else {

            $notice = '
                <div class="alert alert-danger">
                    Could not save the payment.
                </div>
            ';
        }
    }
}


// =====================================================
// GET RECENT PAYMENTS
// =====================================================

$payments = $ready
    ? mysqli_query(
        $conn,
        "
        SELECT
            f.*,
            s.name AS student_name,
            c.class_name AS class_name

        FROM fee_payments f

        INNER JOIN students s
            ON s.id = f.student_id

        LEFT JOIN classes c
            ON c.id = s.class_id

        ORDER BY
            f.id DESC

        LIMIT 25
        "
    )
    : false;


app_header('Fee Management', 'fees');

?>


<div class="page-intro">

    <div>

        <h2>
            Fee management
        </h2>

        <p>
            Record payments and monitor outstanding balances.
        </p>

    </div>

</div>


<?= $notice ?>


<?php if (!$ready): ?>

    <div class="alert alert-warning">

        Import
        <strong>database/school_modules.sql</strong>
        in phpMyAdmin first to activate Fees, Grades and Attendance.

    </div>


<?php else: ?>


    <!-- =================================================
         SELECT CLASS
    ================================================== -->

    <div class="card mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                Select Class
            </h5>


            <form method="get">

                <div class="row">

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


                            <?php if ($classes): ?>

                                <?php while ($class = mysqli_fetch_assoc($classes)): ?>

                                    <option
                                        value="<?= $class['id'] ?>"
                                        <?= $selected_class == $class['id'] ? 'selected' : '' ?>>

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


    <!-- =================================================
         RECORD PAYMENT
    ================================================== -->

    <?php if ($selected_class > 0): ?>


        <div class="card mb-4">

            <div class="card-body p-4">


                <h5 class="fw-bold mb-1">
                    Record Payment
                </h5>

                <p class="text-muted mb-4">
                    Record fee payment for a student of this class.
                </p>


                <?php if ($students && mysqli_num_rows($students) > 0): ?>


                    <form method="post">

                        <input
                            type="hidden"
                            name="class_id"
                            value="<?= $selected_class ?>">


                        <!-- STUDENT -->

                        <div class="mb-3">

                            <label class="form-label">
                                Student
                            </label>


                            <select
                                class="form-select"
                                name="student_id"
                                required>

                                <option value="">
                                    Select student
                                </option>


                                <?php while ($s = mysqli_fetch_assoc($students)): ?>

                                    <option value="<?= $s['id'] ?>">

                                        <?= e($s['name']) ?>

                                    </option>

                                <?php endwhile; ?>

                            </select>

                        </div>


                        <!-- MONTH + PAID ON -->

                        <div class="row g-3">


                            <div class="col-md-6">

                                <label class="form-label">
                                    Month
                                </label>

                                <input
                                    class="form-control"
                                    type="month"
                                    name="fee_month"
                                    required>

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Paid on
                                </label>

                                <input
                                    class="form-control"
                                    type="date"
                                    name="paid_on">

                            </div>


                        </div>


                        <!-- AMOUNT DUE + PAID -->

                        <div class="row g-3 mt-1">


                            <div class="col-md-6">

                                <label class="form-label">
                                    Amount due
                                </label>

                                <input
                                    class="form-control"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    name="amount_due"
                                    placeholder="5000"
                                    required>

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Amount paid
                                </label>

                                <input
                                    class="form-control"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    name="amount_paid"
                                    placeholder="5000"
                                    required>

                            </div>


                        </div>


                        <!-- PAYMENT METHOD -->

                        <div class="mt-3">

                            <label class="form-label">
                                Method
                            </label>


                            <select
                                class="form-select"
                                name="payment_method">

                                <option value="Cash">
                                    Cash
                                </option>

                                <option value="Bank transfer">
                                    Bank transfer
                                </option>

                                <option value="Online">
                                    Online
                                </option>

                            </select>

                        </div>


                        <!-- NOTES -->

                        <div class="mt-3">

                            <label class="form-label">
                                Notes
                            </label>


                            <input
                                class="form-control"
                                name="remarks"
                                placeholder="Optional notes">

                        </div>


                        <!-- SAVE PAYMENT -->

                        <button
                            type="submit"
                            class="btn btn-primary mt-4"
                            name="save_fee">

                            <i class="bi bi-check2-circle me-1"></i>

                            Save Payment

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


    <!-- =================================================
         RECENT FEES
    ================================================== -->

    <div class="card">

        <div class="card-body p-0">


            <div class="p-4 border-bottom">

                <h5 class="fw-bold mb-1">
                    Recent Fees
                </h5>

                <p class="text-muted mb-0">
                    Recently recorded fee payments.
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
                                Month
                            </th>

                            <th>
                                Due
                            </th>

                            <th>
                                Paid
                            </th>

                            <th>
                                Status
                            </th>

                            <th class="text-nowrap">
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php if ($payments && mysqli_num_rows($payments) > 0): ?>


                            <?php while ($p = mysqli_fetch_assoc($payments)): ?>


                                <?php

                                $balance =
                                    (float) $p['amount_due'] -
                                    (float) $p['amount_paid'];

                                ?>


                                <tr>


                                    <!-- CLASS -->

                                    <td>

                                        <?php if (!empty($p['class_name'])): ?>

                                            <span
                                                class="badge badge-soft-primary"
                                                style="
                                                    color: #1044d4 !important;
                                                    background-color: #dbeafe !important;
                                                ">

                                                <?= e($p['class_name']) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                No class assigned
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- STUDENT -->

                                    <td class="fw-semibold">

                                        <?= e($p['student_name']) ?>

                                    </td>


                                    <!-- MONTH -->

                                    <td>

                                        <?= e($p['fee_month']) ?>

                                    </td>


                                    <!-- DUE -->

                                    <td>

                                        Rs
                                        <?= number_format(
                                            $p['amount_due'],
                                            2
                                        ) ?>

                                    </td>


                                    <!-- PAID -->

                                    <td>

                                        Rs
                                        <?= number_format(
                                            $p['amount_paid'],
                                            2
                                        ) ?>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <span
                                            class="badge
                                                <?= $balance <= 0
                                                    ? 'badge-soft-success'
                                                    : 'badge-soft-warning'
                                                ?>">

                                            <?= $balance <= 0
                                                ? 'Paid'
                                                : 'Due: Rs ' .
                                                number_format($balance, 2)
                                            ?>

                                        </span>

                                    </td>


                                    <!-- ACTION -->

                                    <td class="text-nowrap">


                                        <a
                                            href="edit-fees.php?id=<?= $p['id'] ?>"
                                            class="btn btn-sm btn-outline-primary">

                                            <i class="bi bi-pencil"></i>

                                        </a>


                                        <a
                                            href="fees.php?delete=<?= $p['id'] ?>"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Are you sure you want to delete this fee payment record?')">

                                            <i class="bi bi-trash"></i>

                                        </a>


                                    </td>


                                </tr>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center text-muted py-5">

                                    <i class="bi bi-cash-stack fs-2 d-block mb-2"></i>

                                    No fee payments recorded yet.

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