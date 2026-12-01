<?php

session_start();

require_once './config.php';
require_once './includes/layout.php';

require_admin();

$notice = '';


// ================= GET PAYMENT ID =================

if (!isset($_GET['id'])) {

    header('Location: fees.php');
    exit();

}

$id = (int) $_GET['id'];


// ================= CHECK TABLE =================

$ready = table_exists($conn, 'fee_payments');

if (!$ready) {

    header('Location: fees.php');
    exit();

}


// ================= GET PAYMENT RECORD =================

$result = mysqli_query(
    $conn,
    "SELECT *
     FROM fee_payments
     WHERE id=$id
     LIMIT 1"
);


if (!$result || mysqli_num_rows($result) === 0) {

    header('Location: fees.php');
    exit();

}


$payment = mysqli_fetch_assoc($result);


// ================= UPDATE PAYMENT =================

if (isset($_POST['update_fee'])) {

    $student = (int) $_POST['student_id'];

    $month = mysqli_real_escape_string(
        $conn,
        $_POST['fee_month']
    );

    $due = (float) $_POST['amount_due'];

    $paid = (float) $_POST['amount_paid'];

    $date = $_POST['paid_on'] ?: null;

    $method = mysqli_real_escape_string(
        $conn,
        $_POST['payment_method']
    );

    $remarks = mysqli_real_escape_string(
        $conn,
        $_POST['remarks']
    );


    // ================= VALIDATION =================

    if ($due < 0 || $paid < 0) {

        $notice = '
            <div class="alert alert-danger">
                Amount cannot be negative.
            </div>
        ';

    } elseif ($paid > $due) {

        $notice = '
            <div class="alert alert-danger">
                Amount paid cannot exceed amount due.
            </div>
        ';

    } else {


        $sql = "
            UPDATE fee_payments
            SET
                student_id=$student,
                fee_month='$month',
                amount_due=$due,
                amount_paid=$paid,
                paid_on=" .
                (
                    $date
                        ? "'" . mysqli_real_escape_string($conn, $date) . "'"
                        : "NULL"
                )
                . ",
                payment_method='$method',
                remarks='$remarks'
            WHERE id=$id
        ";


        if (mysqli_query($conn, $sql)) {

            header('Location: fees.php');
            exit();

        } else {

            $notice = '
                <div class="alert alert-danger">
                    Could not update payment.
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

app_header('Edit Fee Payment', 'fees');

?>


<div class="page-intro">

    <div>

        <h2>
            Edit fee payment
        </h2>

        <p>
            Update the payment information and keep fee records accurate.
        </p>

    </div>


    <a
        href="fees.php"
        class="btn btn-light"
    >
        <i class="bi bi-arrow-left me-1"></i>
        Back to fees
    </a>

</div>


<?= $notice ?>


<div class="row g-4">


    <!-- Edit Payment -->

    <div class="col-lg-8">

        <div class="card">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    Payment details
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
                                    <?= $payment['student_id'] == $s['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($s['name']) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- Month and Paid On -->

                    <div class="row g-2">

                        <div class="col-6">

                            <label class="form-label">
                                Month
                            </label>

                            <input
                                class="form-control"
                                type="month"
                                name="fee_month"
                                value="<?= e($payment['fee_month']) ?>"
                                required
                            >

                        </div>


                        <div class="col-6">

                            <label class="form-label">
                                Paid on
                            </label>

                            <input
                                class="form-control"
                                type="date"
                                name="paid_on"
                                value="<?= e($payment['paid_on'] ?? '') ?>"
                            >

                        </div>

                    </div>


                    <!-- Amount Due and Paid -->

                    <div class="row g-2 mt-1">

                        <div class="col-6">

                            <label class="form-label">
                                Amount due
                            </label>

                            <input
                                class="form-control"
                                type="number"
                                min="0"
                                step="0.01"
                                name="amount_due"
                                value="<?= e($payment['amount_due']) ?>"
                                required
                            >

                        </div>


                        <div class="col-6">

                            <label class="form-label">
                                Amount paid
                            </label>

                            <input
                                class="form-control"
                                type="number"
                                min="0"
                                step="0.01"
                                name="amount_paid"
                                value="<?= e($payment['amount_paid']) ?>"
                                required
                            >

                        </div>

                    </div>


                    <!-- Payment Method -->

                    <div class="mt-3">

                        <label class="form-label">
                            Method
                        </label>

                        <select
                            class="form-select"
                            name="payment_method"
                        >

                            <option
                                value="Cash"
                                <?= $payment['payment_method'] === 'Cash'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Cash
                            </option>


                            <option
                                value="Bank transfer"
                                <?= $payment['payment_method'] === 'Bank transfer'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Bank transfer
                            </option>


                            <option
                                value="Online"
                                <?= $payment['payment_method'] === 'Online'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Online
                            </option>

                        </select>

                    </div>


                    <!-- Notes -->

                    <div class="mt-3">

                        <label class="form-label">
                            Notes
                        </label>

                        <input
                            class="form-control"
                            name="remarks"
                            value="<?= e($payment['remarks']) ?>"
                        >

                    </div>


                    <!-- Buttons -->

                    <div class="d-flex gap-2 mt-4">

                        <button
                            type="submit"
                            class="btn btn-primary"
                            name="update_fee"
                        >
                            <i class="bi bi-check2-circle me-1"></i>
                            Update payment
                        </button>


                        <a
                            href="fees.php"
                            class="btn btn-light"
                        >
                            Cancel
                        </a>

                    </div>


                </form>

            </div>

        </div>

    </div>


    <!-- Payment Information -->

    <div class="col-lg-4">

        <div class="card h-100">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    Payment information
                </h5>


                <p class="text-muted mb-4">
                    Review the current payment details before
                    saving your changes.
                </p>


                <div class="mb-3">

                    <div class="text-muted small">
                        Amount due
                    </div>

                    <div class="fw-semibold mt-1">
                        Rs <?= number_format($payment['amount_due'], 2) ?>
                    </div>

                </div>


                <div class="mb-3">

                    <div class="text-muted small">
                        Amount paid
                    </div>

                    <div class="fw-semibold mt-1">
                        Rs <?= number_format($payment['amount_paid'], 2) ?>
                    </div>

                </div>


                <div>

                    <div class="text-muted small">
                        Current balance
                    </div>

                    <div class="fw-semibold mt-1">

                        <?php
                        $balance =
                            $payment['amount_due'] -
                            $payment['amount_paid'];
                        ?>

                        Rs <?= number_format($balance, 2) ?>

                    </div>

                </div>

            </div>

        </div>

    </div>


</div>


<?php

app_footer();

?>
