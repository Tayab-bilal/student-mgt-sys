<?php
session_start();
require_once("./config.php");
require_once("./includes/layout.php");
require_admin();
$msg = "";

if (isset($_POST["btn_submit"])) {

    $txt_name = $_POST["txt_name"];
    $txt_email = $_POST["txt_email"];
    $portal_password = (string)($_POST["portal_password"] ?? '');
    $txt_phone = $_POST["txt_phone"];
    $txt_age = $_POST["txt_age"];
    $txt_gender = $_POST["txt_gender"];
    $txt_subject = $_POST["txt_subject"];
    $txt_address = $_POST["txt_address"];

    // Selected classes
    $class_ids = $_POST["class_id"] ?? [];

    // Image
    $txt_image = $_FILES["txt_image"]["name"];
    $txt_image_tmp = $_FILES["txt_image"]["tmp_name"];

    move_uploaded_file($txt_image_tmp, "uploads/$txt_image");

    // Teacher insert
    if (strlen($portal_password) < 8) {
        $msg = '<div class="alert alert-danger" role="alert">Set a teacher portal password of at least 8 characters.</div>';
    } else {
    mysqli_begin_transaction($conn);
    $insert_teacher = mysqli_prepare($conn, 'INSERT INTO teachers (name, email, phone, age, gender, subject, address, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($insert_teacher, 'ssssssss', $txt_name, $txt_email, $txt_phone, $txt_age, $txt_gender, $txt_subject, $txt_address, $txt_image);
    $res = mysqli_stmt_execute($insert_teacher);
    $teacher_id = $res ? mysqli_insert_id($conn) : 0;
    mysqli_stmt_close($insert_teacher);

    if ($res) {

        $portal_hash = password_hash($portal_password, PASSWORD_DEFAULT);
        $account_stmt = mysqli_prepare($conn, 'INSERT INTO teachers_admins (teacher_id, name, email, password) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($account_stmt, 'isss', $teacher_id, $txt_name, $txt_email, $portal_hash);
        $account_created = mysqli_stmt_execute($account_stmt);
        mysqli_stmt_close($account_stmt);

        $classes_created = true;
        $class_stmt = mysqli_prepare($conn, 'INSERT INTO teachers_classes (teacher_id, class_id) VALUES (?, ?)');
        foreach ($class_ids as $class_id) {
            $class_id = (int)$class_id;
            mysqli_stmt_bind_param($class_stmt, 'ii', $teacher_id, $class_id);
            if (!mysqli_stmt_execute($class_stmt)) $classes_created = false;
        }
        mysqli_stmt_close($class_stmt);

        if ($account_created && $classes_created) {
            mysqli_commit($conn);
            $msg = '<div class="alert alert-primary" role="alert">Teacher, portal login, and class assignments created successfully.</div>';
        } else {
            mysqli_rollback($conn);
            $msg = '<div class="alert alert-danger" role="alert">The teacher could not be fully created. Check that the email is not already in use and review class assignments.</div>';
        }

    } else {
        mysqli_rollback($conn);
        $msg = '<div class="alert alert-danger" role="alert">Teacher was not created. Check the email and try again.</div>';
    }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Teacher | Student Management System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
        }

        .teacher-page {
            padding: 28px;
        }

        .page-header {
            margin-bottom: 22px;
        }

        .page-title {
            color: #102a43;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .page-subtitle {
            color: #6b7c93;
            font-size: 14px;
            margin: 0;
        }

        .form-card {
            background: #fff;
            border: 1px solid #e6ecf3;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(16, 42, 67, 0.06);
            overflow: hidden;
        }

        .form-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid #e6ecf3;
            background: #fff;
        }

        .form-card-title {
            color: #102a43;
            font-size: 17px;
            font-weight: 700;
            margin: 0;
        }

        .form-card-subtitle {
            color: #7b8794;
            font-size: 13px;
            margin: 4px 0 0;
        }

        .form-card-body {
            padding: 24px 22px;
        }

        .section-title {
            color: #102a43;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .section-title i {
            color: #2563eb;
            margin-right: 7px;
        }

        .form-label {
            color: #334e68;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-control,
        .form-select {
            border-color: #d9e2ec;
            border-radius: 7px;
            min-height: 42px;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.10);
        }

        textarea.form-control {
            min-height: 92px;
            resize: vertical;
        }

        .input-group-text {
            background: #f8fafc;
            border-color: #d9e2ec;
            color: #627d98;
        }

        .class-box {
            border: 1px solid #d9e2ec;
            border-radius: 8px;
            padding: 14px;
            background: #fbfcfe;
        }

        .class-help {
            color: #829ab1;
            font-size: 12px;
            margin-top: 7px;
        }

        .form-divider {
            border-top: 1px solid #e6ecf3;
            margin: 4px 0 22px;
        }

        .action-bar {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            border-top: 1px solid #e6ecf3;
            padding-top: 20px;
            margin-top: 4px;
        }

        .btn {
            border-radius: 7px;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 18px;
        }

        .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
        }

        .btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }

        .btn-light {
            background: #f8fafc;
            border: 1px solid #d9e2ec;
            color: #486581;
        }

        .btn-light:hover {
            background: #eef2f7;
            border-color: #cbd5e1;
        }

        .alert {
            border-radius: 8px;
            font-size: 14px;
        }

        @media (max-width: 767px) {
            .teacher-page {
                padding: 18px 14px;
            }

            .form-card-body {
                padding: 20px 16px;
            }

            .action-bar {
                justify-content: stretch;
                flex-direction: column-reverse;
            }

            .action-bar .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <!-- Main application layout / sidebar -->
    <?php
    /*
     * Keep the existing application layout.
     * The form itself is only the page content.
     */
    app_header("Add Teacher");
    ?>

    <main class="teacher-page">

        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-person-plus-fill me-2"></i>
                Add Teacher
            </h1>
            <p class="page-subtitle">
                Add a new teacher and assign the required classes.
            </p>
        </div>

        <?php echo $msg; ?>

        <div class="form-card">

            <div class="form-card-header">
                <h2 class="form-card-title">Teacher Information</h2>
                <p class="form-card-subtitle">
                    Enter the teacher's personal and professional details below.
                </p>
            </div>

            <div class="form-card-body">

                <form action="" method="post" enctype="multipart/form-data">

                    <!-- Personal Information -->
                    <div class="section-title">
                        <i class="bi bi-person-vcard"></i>
                        Personal Information
                    </div>

                    <div class="row g-3">

                        <!-- Teacher Name -->
                        <div class="col-lg-6">
                            <label class="form-label">Teacher Name</label>

                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-person"></i>
                                </span>

                                <input
                                    type="text"
                                    name="txt_name"
                                    class="form-control"
                                    placeholder="Enter teacher name"
                                    required>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="col-lg-6">
                            <label class="form-label">Email Address</label>

                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-envelope"></i>
                                </span>

                                <input
                                    type="email"
                                    name="txt_email"
                                    class="form-control"
                                    placeholder="example@email.com"
                                    required>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <label class="form-label" for="portal_password">Teacher portal password</label>
                            <input type="password" id="portal_password" name="portal_password" class="form-control" minlength="8" autocomplete="new-password" placeholder="At least 8 characters" required>
                            <div class="form-text">The teacher will use this with the email above to sign in.</div>
                        </div>

                        <!-- Phone -->
                        <div class="col-lg-6">
                            <label class="form-label">Phone Number</label>

                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-telephone"></i>
                                </span>

                                <input
                                    type="text"
                                    name="txt_phone"
                                    class="form-control"
                                    placeholder="Enter phone number"
                                    required>
                            </div>
                        </div>

                        <!-- Age -->
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Age</label>

                            <input
                                type="number"
                                name="txt_age"
                                class="form-control"
                                placeholder="Enter age"
                                required>
                        </div>

                        <!-- Gender -->
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Gender</label>

                            <select
                                name="txt_gender"
                                class="form-select"
                                required>

                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>

                            </select>
                        </div>

                    </div>

                    <div class="form-divider mt-4"></div>

                    <!-- Professional Information -->
                    <div class="section-title">
                        <i class="bi bi-briefcase"></i>
                        Professional Information
                    </div>

                    <div class="row g-3">

                        <!-- Subject -->
                        <div class="col-lg-6">
                            <label class="form-label">Subject</label>

                            <input
                                type="text"
                                name="txt_subject"
                                class="form-control"
                                placeholder="Enter teacher subject"
                                required>
                        </div>

                        <!-- Teacher Image -->
                        <div class="col-lg-6">
                            <label class="form-label">Teacher Image</label>

                            <input
                                type="file"
                                name="txt_image"
                                class="form-control"
                                accept="image/*">
                        </div>

                        <!-- Classes -->
                        <div class="col-12">
                            <label class="form-label">Assigned Classes</label>

                            <div class="class-box">
                                <select
                                    name="class_id[]"
                                    class="form-select"
                                    multiple
                                    required>

                                    <?php
                                    $class_sql = "SELECT * FROM classes ORDER BY id ASC";
                                    $class_result = mysqli_query($conn, $class_sql);

                                    while ($class = mysqli_fetch_assoc($class_result)) {
                                    ?>

                                        <option value="<?php echo $class['id']; ?>">
                                            <?php echo $class['class_name']; ?>
                                        </option>

                                    <?php
                                    }
                                    ?>

                                </select>

                                <div class="class-help">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Hold Ctrl and select multiple classes.
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="form-divider mt-4"></div>

                    <!-- Address -->
                    <div class="section-title">
                        <i class="bi bi-geo-alt"></i>
                        Contact Information
                    </div>

                    <div class="row g-3">

                        <div class="col-12">
                            <label class="form-label">Address</label>

                            <textarea
                                name="txt_address"
                                class="form-control"
                                rows="3"
                                placeholder="Enter teacher address"
                                required></textarea>
                        </div>

                    </div>

                    <!-- Buttons -->
                    <div class="action-bar">

                        <a href="teachers.php" class="btn btn-light">
                            <i class="bi bi-arrow-left me-1"></i>
                            Cancel
                        </a>

                        <button
                            type="submit"
                            name="btn_submit"
                            class="btn btn-primary">

                            <i class="bi bi-plus-circle me-1"></i>
                            Add Teacher

                        </button>

                    </div>

                </form>

            </div>
        </div>

    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
