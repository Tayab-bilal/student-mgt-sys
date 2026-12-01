<?php

session_start();
require_once("./config.php");
require_once("./includes/layout.php");
require_admin();
// require_once("./logout.php");

$msg = "";

if (isset($_GET["id"])) {
    $id = $_GET["id"];
} else {
    header("location:parents.php");
}

$msg = "";

if (isset($_POST["btn_submit"])) {

    $txt_name = $_POST["txt_name"];
    $txt_email = $_POST["txt_email"];
    $txt_phone = $_POST["txt_phone"];
    $txt_age = $_POST["txt_age"];
    $txt_gender = $_POST["txt_gender"];
    $txt_created_at = $_POST["txt_created_at"];
    $txt_address = $_POST["txt_address"];
    $portal_password = (string)($_POST["portal_password"] ?? '');
    $id = (int)$id;
    $portal_exists = (int) scalar($conn, 'SELECT COUNT(*) FROM parents_admins WHERE parent_id=' . $id);

    if (!$portal_exists && strlen($portal_password) < 8) {
        $msg = '<div class="alert alert-danger">Set a portal password of at least 8 characters to activate this parent account.</div>';
    } else {

    if (empty($_FILES["txt_image"]["name"])) {
        $txt_image = $_POST["txt_image_old"];
    } else {
        $txt_image = $_FILES["txt_image"]["name"];
        $txt_image_tmp = $_FILES["txt_image"]["tmp_name"];

        move_uploaded_file($txt_image_tmp, "uploads/$txt_image");
    }

    mysqli_begin_transaction($conn);
    $parent_stmt = mysqli_prepare($conn, 'UPDATE parents SET name=?, email=?, phone=?, age=?, gender=?, created_at=?, address=?, image=? WHERE id=?');
    if ($parent_stmt) {
        mysqli_stmt_bind_param($parent_stmt, 'sssissssi', $txt_name, $txt_email, $txt_phone, $txt_age, $txt_gender, $txt_created_at, $txt_address, $txt_image, $id);
        $res = mysqli_stmt_execute($parent_stmt);
        mysqli_stmt_close($parent_stmt);
    } else {
        $res = false;
    }
    $account_stmt = null;
    if ($res && $portal_exists && $portal_password !== '') {
        $password_hash = password_hash($portal_password, PASSWORD_DEFAULT);
        $account_stmt = mysqli_prepare($conn, 'UPDATE parents_admins SET name=?, email=?, password=? WHERE parent_id=?');
        if ($account_stmt) {
            mysqli_stmt_bind_param($account_stmt, 'sssi', $txt_name, $txt_email, $password_hash, $id);
            $res = mysqli_stmt_execute($account_stmt);
        } else $res = false;
    } elseif ($res && $portal_exists) {
        $account_stmt = mysqli_prepare($conn, 'UPDATE parents_admins SET name=?, email=? WHERE parent_id=?');
        if ($account_stmt) {
            mysqli_stmt_bind_param($account_stmt, 'ssi', $txt_name, $txt_email, $id);
            $res = mysqli_stmt_execute($account_stmt);
        } else $res = false;
    } elseif ($res) {
        $password_hash = password_hash($portal_password, PASSWORD_DEFAULT);
        $account_stmt = mysqli_prepare($conn, 'INSERT INTO parents_admins (parent_id, name, email, password) VALUES (?, ?, ?, ?)');
        if ($account_stmt) {
            mysqli_stmt_bind_param($account_stmt, 'isss', $id, $txt_name, $txt_email, $password_hash);
            $res = mysqli_stmt_execute($account_stmt);
        } else $res = false;
    }
    if ($account_stmt) mysqli_stmt_close($account_stmt);
    if ($res) {
        mysqli_commit($conn);
        header("Location: parents.php");
        exit();
    } else {
        mysqli_rollback($conn);
        $msg = '<div class="alert alert-danger" role="alert">
                    Data not updated
                </div>';
    }
    }
}

$sql = "select * from parents where id = '$id' ";
$res = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($res);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Parent | Student Management System</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        body {
            background: #f4f7fb;
        }

        .parent-page {
            padding: 28px;
        }

        /* =========================
           PAGE HEADER
        ========================= */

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

        /* =========================
           FORM CARD
        ========================= */

        .form-card {
            background: #ffffff;
            border: 1px solid #e6ecf3;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(16, 42, 67, 0.06);
            overflow: hidden;
        }

        .form-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid #e6ecf3;
            background: #ffffff;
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

        /* =========================
           SECTION TITLE
        ========================= */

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

        /* =========================
           FORM
        ========================= */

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

        /* =========================
           IMAGE PREVIEW
        ========================= */

        .current-image {
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .current-image img {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #d9e2ec;
        }

        .current-image-text {
            font-size: 12px;
            color: #7b8794;
        }

        /* =========================
           DIVIDER
        ========================= */

        .form-divider {
            border-top: 1px solid #e6ecf3;
            margin: 4px 0 22px;
        }

        /* =========================
           ACTION BAR
        ========================= */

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

        /* =========================
           ALERT
        ========================= */

        .alert {
            border-radius: 8px;
            font-size: 14px;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 767px) {

            .parent-page {
                padding: 18px;
            }

            .page-title {
                font-size: 21px;
            }

            .form-card-body {
                padding: 20px 16px;
            }

            .form-card-header {
                padding: 16px;
            }

            .action-bar {
                flex-direction: column;
            }

            .action-bar .btn {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<?php app_header("Edit Parent"); ?>


<div class="parent-page">

    <!-- =========================
         PAGE HEADER
    ========================= -->

    <div class="page-header">

        <h1 class="page-title">
            Edit Parent
        </h1>

        <p class="page-subtitle">
            Update the parent's information and profile details.
        </p>

    </div>


    <!-- =========================
         FORM CARD
    ========================= -->

    <div class="form-card">

        <div class="form-card-header">

            <h2 class="form-card-title">
                <i class="bi bi-person-gear me-1"></i>
                Parent Information
            </h2>

            <p class="form-card-subtitle">
                Update the information below and save your changes.
            </p>

        </div>


        <div class="form-card-body">

            <?php echo $msg; ?>


            <form action="" method="post" enctype="multipart/form-data">

                <!-- =========================
                     PERSONAL INFORMATION
                ========================= -->

                <div class="section-title">

                    <i class="bi bi-person-vcard"></i>
                    Personal Information

                </div>


                <div class="row">


                    <!-- Parent Name -->

                    <div class="col-md-6 mb-4">

                        <label class="form-label">
                            Parent Name
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-person"></i>
                            </span>

                            <input
                                type="text"
                                name="txt_name"
                                class="form-control"
                                placeholder="Enter parent name"
                                value="<?php echo $row["name"]; ?>"
                            >

                        </div>

                    </div>


                    <!-- Email -->

                    <div class="col-md-6 mb-4">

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
                                value="<?php echo $row["email"]; ?>"
                            >

                        </div>

                    </div>


                    <div class="col-md-6 mb-4">
                        <label class="form-label" for="portal_password">Portal password</label>
                        <input type="password" id="portal_password" name="portal_password" class="form-control" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current password">
                        <div class="form-text">Set a password here to activate or reset this parent’s portal access.</div>
                    </div>


                    <!-- Phone -->

                    <div class="col-md-6 mb-4">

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
                                value="<?php echo $row["phone"]; ?>"
                            >

                        </div>

                    </div>


                    <!-- Age -->

                    <div class="col-md-6 mb-4">

                        <label class="form-label">
                            Age
                        </label>

                        <input
                            type="number"
                            name="txt_age"
                            class="form-control"
                            placeholder="Enter parent age"
                            value="<?php echo $row["age"]; ?>"
                        >

                    </div>


                    <!-- Gender -->

                    <div class="col-md-6 mb-4">

                        <label class="form-label">
                            Gender
                        </label>

                        <select name="txt_gender" class="form-select">

                            <option value="">
                                Select Gender
                            </option>

                            <option
                                value="Male"
                                <?php echo ($row["gender"] == "Male") ? "selected" : ""; ?>
                            >
                                Male
                            </option>

                            <option
                                value="Female"
                                <?php echo ($row["gender"] == "Female") ? "selected" : ""; ?>
                            >
                                Female
                            </option>

                        </select>

                    </div>


                    <!-- Created At -->

                    <div class="col-md-6 mb-4">

                        <label class="form-label">
                            Created At
                        </label>

                        <input
                            type="text"
                            name="txt_created_at"
                            class="form-control"
                            value="<?php echo $row["created_at"]; ?>"
                        >

                    </div>

                </div>


                <div class="form-divider"></div>


                <!-- =========================
                     CONTACT INFORMATION
                ========================= -->

                <div class="section-title">

                    <i class="bi bi-geo-alt"></i>
                    Contact Information

                </div>


                <div class="row">


                    <!-- Parent Image -->

                    <div class="col-md-6 mb-4">

                        <label class="form-label">
                            Parent Image
                        </label>

                        <input
                            type="file"
                            name="txt_image"
                            class="form-control"
                            accept="image/*"
                        >

                        <input
                            type="hidden"
                            name="txt_image_old"
                            value="<?php echo $row["image"]; ?>"
                        >


                        <div class="current-image">

                            <img
                                src="./uploads/<?php echo $row["image"]; ?>"
                                alt="Parent Image"
                            >

                            <span class="current-image-text">
                                Current parent image
                            </span>

                        </div>

                    </div>


                    <!-- Address -->

                    <div class="col-12 mb-4">

                        <label class="form-label">
                            Address
                        </label>

                        <textarea
                            name="txt_address"
                            class="form-control"
                            rows="4"
                            placeholder="Enter parent address"><?php echo $row["name"]; ?></textarea>

                    </div>

                </div>


                <!-- =========================
                     ACTION BUTTONS
                ========================= -->

                <div class="action-bar">

                    <a
                        href="parents.php"
                        class="btn btn-light"
                    >
                        <i class="bi bi-x-circle me-1"></i>
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="btn_submit"
                        class="btn btn-primary"
                    >

                        <i class="bi bi-check-circle me-1"></i>
                        Update Parent

                    </button>

                </div>


            </form>

        </div>

    </div>

</div>


<!-- Bootstrap JS -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
