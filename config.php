<?php
ob_start();

define("SERVER","localhost");
define("USERNAME","root");
define("PASSWORD","");
define("DATABASE","student_management");

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect(SERVER, USERNAME, PASSWORD, DATABASE);
if (!$conn) {
    http_response_code(503);
    exit('The application database is currently unavailable. Check the local MySQL service and database configuration.');
}
mysqli_set_charset($conn, 'utf8mb4');

?>
