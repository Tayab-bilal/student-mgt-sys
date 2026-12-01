<?php

session_start();

require_once("./config.php");

$msg = "";


/* ================= ADMIN LOGIN CHECK ================= */

if (!isset($_SESSION["ADMINS_ID"])) {
    header("Location: login.php");
    exit();
}

$admins_name = $_SESSION["ADMINS_NAME"] ?? "Admins";


/* ================= ADD CLASS ================= */

if (isset($_POST["btn_add"])) {

    $class_name = trim($_POST["class_name"]);

    if ($class_name == "") {

        $msg = '<div class="alert alert-danger" role="alert">
                    Please enter class name.
                </div>';

    } else {

        $check_sql = "SELECT * FROM classes WHERE class_name = '$class_name'";

        $check_res = mysqli_query($conn, $check_sql);

        if (mysqli_num_rows($check_res) > 0) {

            $msg = '<div class="alert alert-danger" role="alert">
                        This class already exists.
                    </div>';

        } else {

            $sql = "INSERT INTO classes (class_name)
                    VALUES ('$class_name')";

            if (mysqli_query($conn, $sql)) {

                header("Location: classes.php");
                exit();

            } else {

                $msg = '<div class="alert alert-danger" role="alert">
                            Something went wrong. Please try again.
                        </div>';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Class - Student Management System</title>

    <!-- Bootstrap 5.3.3 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        body {
            background-color: #f8f9fa;
        }

        .top-navbar {
            background: #212529;
        }

        .page-content {
            padding: 30px;
        }

        .form-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .page-title {
            font-weight: 600;
        }

        .form-label {
            font-weight: 500;
        }

        @media (max-width: 767px) {

            .page-content {
                padding: 20px 15px;
            }

            .form-card {
                padding: 20px;
            }

        }

    </style>

</head>

<body>


<!-- ================= TOP NAVBAR ================= -->

<nav class="navbar navbar-dark top-navbar">

    <div class="container-fluid">

        <span class="navbar-brand mb-0 h1">
            <i class="bi bi-mortarboard-fill me-2"></i>
            Student Management
        </span>


        <div class="d-flex align-items-center text-white">

            <i class="bi bi-person-circle fs-5 me-2"></i>

            <span>
                <?php echo htmlspecialchars($admins_name); ?>
            </span>

        </div>

    </div>

</nav>



<!-- ================= MAIN CONTENT ================= -->

<div class="container-fluid page-content">


    <!-- Page Heading -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="page-title mb-1">
                Add Class
            </h2>

            <p class="text-muted mb-0">
                Add a new class to the system
            </p>

        </div>


        <a href="classes.php" class="btn btn-secondary">

            <i class="bi bi-arrow-left me-1"></i>

            Back

        </a>

    </div>



    <!-- Message -->

    <?php echo $msg; ?>



    <!-- ================= FORM CARD ================= -->

    <div class="row">

        <div class="col-12 col-md-8 col-lg-6">

            <div class="form-card">


                <form method="POST">


                    <!-- Class Name -->

                    <div class="mb-4">

                        <label for="class_name" class="form-label">

                            Class Name

                        </label>

                        <input
                            type="text"
                            name="class_name"
                            id="class_name"
                            class="form-control"
                            placeholder="Enter class name"
                            required
                        >

                    </div>



                    <!-- Buttons -->

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            name="btn_add"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-plus-lg me-1"></i>

                            Add Class

                        </button>


                        <a
                            href="classes.php"
                            class="btn btn-secondary"
                        >

                            Cancel

                        </a>

                    </div>


                </form>


            </div>

        </div>

    </div>


</div>



<!-- Bootstrap JS -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>


</body>

</html>