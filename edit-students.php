<?php

session_start();
require_once("./config.php");
require_once("./includes/layout.php");
require_admin();
// require_once("./logout.php");

$msg = "";

if (isset($_GET["id"])) {
    $id = (int)$_GET["id"];
} else {
    header("location:students.php");
}

$msg = "";

if (isset($_POST["btn_submit"])) {

    $txt_name = $_POST["txt_name"];
    $txt_email = $_POST["txt_email"];
    $txt_phone = $_POST["txt_phone"];
    $txt_age = $_POST["txt_age"];
    $txt_gender = $_POST["txt_gender"];
    $txt_course = $_POST["txt_course"];
    $teacher_id = (int)($_POST["teacher_id"] ?? 0);
    $class_id = (int)($_POST["class_id"] ?? 0);
    $parent_id = ($_POST["parent_id"] ?? '') !== '' ? (int)$_POST["parent_id"] : null;
    $txt_created_at = $_POST["txt_created_at"];
    $txt_address = $_POST["txt_address"];

    if (empty($_FILES["txt_image"]["name"])) {
        $txt_image = $_POST["txt_image_old"];
    } else {
        $txt_image = $_FILES["txt_image"]["name"];
        $txt_image_tmp = $_FILES["txt_image"]["tmp_name"];

        move_uploaded_file($txt_image_tmp, "uploads/$txt_image");
    }

    $relation_stmt = mysqli_prepare($conn, 'SELECT 1 FROM teachers_classes WHERE teacher_id = ? AND class_id = ? LIMIT 1');
    mysqli_stmt_bind_param($relation_stmt, 'ii', $teacher_id, $class_id);
    mysqli_stmt_execute($relation_stmt);
    $assignment_exists = mysqli_stmt_get_result($relation_stmt)->num_rows > 0;
    mysqli_stmt_close($relation_stmt);

    if (!$assignment_exists) {
        $msg = '<div class="alert alert-danger" role="alert">The selected teacher is not assigned to that class. Assign the teacher to the class first.</div>';
    } else {
    $student_stmt = mysqli_prepare($conn, 'UPDATE students SET name=?, email=?, phone=?, age=?, gender=?, course=?, teacher_id=?, class_id=?, parent_id=?, created_at=?, address=?, image=? WHERE id=?');
    mysqli_stmt_bind_param($student_stmt, 'sssissiiisssi', $txt_name, $txt_email, $txt_phone, $txt_age, $txt_gender, $txt_course, $teacher_id, $class_id, $parent_id, $txt_created_at, $txt_address, $txt_image, $id);
    $res = mysqli_stmt_execute($student_stmt);
    mysqli_stmt_close($student_stmt);

    if ($res) {
        header("Location: students.php");
        exit();
    } else {
        $msg = '<div class="alert alert-danger" role="alert">
                    Data not updated
                </div>';
    }
    }
}

$sql = "select * from students where id = '$id' ";
$res = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($res);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Student | Student Management System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        body {
            background: #f4f7fb;
        }

        .student-page {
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

        .form-divider {
            border-top: 1px solid #e6ecf3;
            margin: 4px 0 22px;
        }

        .image-box {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .current-image {
            width: 45px;
            height: 45px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #d9e2ec;
            background: #f8fafc;
        }

        .action-bar {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            border-top: 1px solid #e6ecf3;
            padding-top: 20px;
            margin-top: 24px;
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

            .student-page {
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

    app_header("Edit Student");

    ?>

    <main class="student-page">

        <!-- Page Header -->
        <div class="page-header">

            <h1 class="page-title">

                <i class="bi bi-pencil-square me-2"></i>
                Edit Student

            </h1>

            <p class="page-subtitle">

                Update the student's personal, academic and contact information.

            </p>

        </div>


        <!-- Message -->
        <?php echo $msg; ?>


        <!-- Main Form Card -->
        <div class="form-card">


            <!-- Card Header -->
            <div class="form-card-header">

                <h2 class="form-card-title">
                    Student Information
                </h2>

                <p class="form-card-subtitle">
                    Update the student's personal, academic and contact details below.
                </p>

            </div>


            <!-- Card Body -->
            <div class="form-card-body">

                <form action="" method="post" enctype="multipart/form-data">


                    <!-- Personal Information -->
                    <div class="section-title">

                        <i class="bi bi-person-vcard"></i>
                        Personal Information

                    </div>


                    <div class="row g-3">


                        <!-- Student Name -->
                        <div class="col-lg-6">

                            <label class="form-label">
                                Student Name
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="bi bi-person"></i>
                                </span>

                                <input
                                    type="text"
                                    name="txt_name"
                                    class="form-control"
                                    placeholder="Enter student name"
                                    value="<?php echo $row["name"]; ?>">

                            </div>

                        </div>


                        <!-- Email -->
                        <div class="col-lg-6">

                            <label class="form-label">
                                Email Address
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="bi bi-envelope"></i>
                                </span>

                                <input
                                    type="email"
                                    name="txt_email"
                                    class="form-control"
                                    placeholder="example@email.com"
                                    value="<?php echo $row["email"]; ?>">

                            </div>

                        </div>


                        <!-- Phone -->
                        <div class="col-lg-6">

                            <label class="form-label">
                                Phone Number
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="bi bi-telephone"></i>
                                </span>

                                <input
                                    type="text"
                                    name="txt_phone"
                                    class="form-control"
                                    placeholder="Enter phone number"
                                    value="<?php echo $row["phone"]; ?>">

                            </div>

                        </div>


                        <!-- Age -->
                        <div class="col-lg-3 col-md-6">

                            <label class="form-label">
                                Age
                            </label>

                            <input
                                type="number"
                                name="txt_age"
                                class="form-control"
                                placeholder="Enter age"
                                value="<?php echo $row["age"]; ?>">

                        </div>


                        <!-- Gender -->
                        <div class="col-lg-3 col-md-6">

                            <label class="form-label">
                                Gender
                            </label>

                            <select
                                name="txt_gender"
                                class="form-select">

                                <option value="">
                                    Select Gender
                                </option>

                                <option
                                    value="Male"
                                    <?php echo ($row["gender"] == "Male") ? "selected" : ""; ?>>

                                    Male

                                </option>

                                <option
                                    value="Female"
                                    <?php echo ($row["gender"] == "Female") ? "selected" : ""; ?>>

                                    Female

                                </option>

                            </select>

                        </div>

                    </div>


                    <div class="form-divider mt-4"></div>


                    <!-- Academic Information -->
                    <div class="section-title">

                        <i class="bi bi-mortarboard"></i>
                        Academic Information

                    </div>


                    <div class="row g-3">


                        <!-- Course -->
                        <div class="col-lg-6">

                            <label class="form-label">
                                Course
                            </label>

                            <input
                                type="text"
                                name="txt_course"
                                class="form-control"
                                placeholder="Enter student course"
                                value="<?php echo $row["course"]; ?>">

                        </div>


                        <!-- Student Image -->
                        <div class="col-lg-6">

                            <label class="form-label">
                                Student Image
                            </label>

                            <input
                                type="file"
                                name="txt_image"
                                class="form-control"
                                accept="image/*">

                            <input
                                type="hidden"
                                name="txt_image_old"
                                value="<?php echo $row["image"]; ?>">

                        </div>


                        <!-- Teacher -->
                        <div class="col-lg-4">

                            <label class="form-label">
                                Select Teacher
                            </label>

                            <select
                                name="teacher_id"
                                class="form-select"
                                required>

                                <option value="">
                                    Select Teacher
                                </option>

                                <?php

                                $teachers = mysqli_query(
                                    $conn,
                                    "SELECT id, name FROM teachers"
                                );

                                while ($teacher = mysqli_fetch_assoc($teachers)) {

                                ?>

                                    <option
                                        value="<?php echo $teacher['id']; ?>"
                                        <?php echo ($row['teacher_id'] == $teacher['id']) ? 'selected' : ''; ?>>

                                        <?php echo $teacher['name']; ?>

                                    </option>

                                <?php

                                }

                                ?>

                            </select>

                        </div>


                        <!-- Class -->
                        <div class="col-lg-4">

                            <label class="form-label">
                                Select Class
                            </label>

                            <select
                                name="class_id"
                                class="form-select"
                                required>

                                <option value="">
                                    Select Class
                                </option>

                                <?php

                                $classes = mysqli_query(
                                    $conn,
                                    "SELECT id, class_name FROM classes"
                                );

                                while ($class = mysqli_fetch_assoc($classes)) {

                                ?>

                                    <option
                                        value="<?php echo $class['id']; ?>"
                                        <?php echo ($row['class_id'] == $class['id']) ? 'selected' : ''; ?>>

                                        <?php echo $class['class_name']; ?>

                                    </option>

                                <?php

                                }

                                ?>

                            </select>

                        </div>


                        <!-- Parent -->
                        <div class="col-lg-4">

                            <label class="form-label">
                                Select Parent
                            </label>

                            <select
                                name="parent_id"
                                class="form-select"
                                required>

                                <option value="">
                                    Select Parent
                                </option>

                                <?php

                                $parents = mysqli_query(
                                    $conn,
                                    "SELECT id, name FROM parents"
                                );

                                while ($parent = mysqli_fetch_assoc($parents)) {

                                ?>

                                    <option
                                        value="<?php echo $parent['id']; ?>"
                                        <?php echo ($row['parent_id'] == $parent['id']) ? 'selected' : ''; ?>>

                                        <?php echo $parent['name']; ?>

                                    </option>

                                <?php

                                }

                                ?>

                            </select>

                        </div>


                        <!-- Created At -->
                        <div class="col-lg-6">

                            <label class="form-label">
                                Created At
                            </label>

                            <input
                                type="text"
                                name="txt_created_at"
                                class="form-control"
                                placeholder="Enter created date"
                                value="<?php echo $row["created_at"]; ?>">

                        </div>


                        <!-- Current Image Preview -->
                        <div class="col-lg-6">

                            <label class="form-label">
                                Current Student Image
                            </label>

                            <div class="image-box">

                                <img
                                    src="./uploads/<?php echo $row["image"]; ?>"
                                    alt="Student Image"
                                    class="current-image">

                                <span class="text-muted small">
                                    Current image
                                </span>

                            </div>

                        </div>

                    </div>


                    <div class="form-divider mt-4"></div>


                    <!-- Contact Information -->
                    <div class="section-title">

                        <i class="bi bi-geo-alt"></i>
                        Contact Information

                    </div>


                    <div class="row g-3">


                        <!-- Address -->
                        <div class="col-12">

                            <label class="form-label">
                                Address
                            </label>

                            <textarea
                                name="txt_address"
                                class="form-control"
                                rows="3"
                                placeholder="Enter student address"><?php echo $row["address"]; ?></textarea>

                        </div>

                    </div>


                    <!-- Buttons -->
                    <div class="action-bar">

                        <a
                            href="students.php"
                            class="btn btn-light">

                            <i class="bi bi-arrow-left me-1"></i>
                            Cancel

                        </a>


                        <button
                            type="submit"
                            name="btn_submit"
                            class="btn btn-primary">

                            <i class="bi bi-check-circle me-1"></i>
                            Update Student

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
