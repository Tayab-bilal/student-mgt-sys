<?php
session_start();
require_once './config.php';
require_once './includes/layout.php';
require_admin();

$studentCount = (int) scalar($conn, 'SELECT COUNT(*) FROM students');
$teacherCount = (int) scalar($conn, 'SELECT COUNT(*) FROM teachers');
$attendanceRate = table_exists($conn, 'attendance')
    ? scalar($conn, "SELECT ROUND(100 * SUM(status='Present') / NULLIF(COUNT(*),0), 1) FROM attendance WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)", '—')
    : '—';
$outstanding = table_exists($conn, 'fee_payments')
    ? (float) scalar($conn, 'SELECT COALESCE(SUM(amount_due-amount_paid),0) FROM fee_payments') : 0;
$monthly = [];
for ($i = 11; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i month"));
    $monthly[$key] = 0;
}
$enrolment = mysqli_query($conn, "SELECT DATE_FORMAT(created_at,'%Y-%m') AS month_key, COUNT(*) AS total FROM students WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL 11 MONTH) GROUP BY month_key ORDER BY month_key");
if ($enrolment) while ($row = mysqli_fetch_assoc($enrolment)) if (isset($monthly[$row['month_key']])) $monthly[$row['month_key']] = (int) $row['total'];
$classLabels = $classValues = [];
$classData = mysqli_query($conn, 'SELECT c.class_name, COUNT(s.id) AS total FROM classes c LEFT JOIN students s ON s.class_id=c.id GROUP BY c.id,c.class_name ORDER BY c.class_name');
if ($classData) while ($row = mysqli_fetch_assoc($classData)) { $classLabels[] = $row['class_name']; $classValues[] = (int) $row['total']; }
$recentStudents = mysqli_query($conn, 'SELECT s.name,s.email,s.created_at,c.class_name FROM students s LEFT JOIN classes c ON c.id=s.class_id ORDER BY s.id DESC LIMIT 6');
app_header('Dashboard', 'dashboard');
?>
<section class="dashboard-intro">
    <div><div class="dashboard-kicker">SCHOOL OVERVIEW</div><h2>Dashboard</h2><p>Overview of your student management system.</p></div>
    <div class="dashboard-date"><i class="bi bi-calendar3"></i> <?= e(date('l, F j, Y')) ?></div>
</section>

<section class="dashboard-stats" aria-label="Key statistics">
    <article class="dashboard-stat"><div class="dashboard-stat-icon blue"><i class="bi bi-people"></i></div><div class="dashboard-stat-label">Total students</div><div class="dashboard-stat-value"><?= number_format($studentCount) ?></div><a href="students.php">View directory <i class="bi bi-arrow-up-right"></i></a></article>
    <article class="dashboard-stat"><div class="dashboard-stat-icon violet"><i class="bi bi-person-workspace"></i></div><div class="dashboard-stat-label">Teachers</div><div class="dashboard-stat-value"><?= number_format($teacherCount) ?></div><a href="teachers.php">Manage staff <i class="bi bi-arrow-up-right"></i></a></article>
    <article class="dashboard-stat"><div class="dashboard-stat-icon amber"><i class="bi bi-calendar-check"></i></div><div class="dashboard-stat-label">Attendance · 30 days</div><div class="dashboard-stat-value"><?= $attendanceRate === '—' ? '—' : e($attendanceRate) . '<small>%</small>' ?></div><a href="attendance.php">View attendance <i class="bi bi-arrow-up-right"></i></a></article>
    <article class="dashboard-stat"><div class="dashboard-stat-icon green"><i class="bi bi-cash-stack"></i></div><div class="dashboard-stat-label">Outstanding fees</div><div class="dashboard-stat-value currency">Rs <?= number_format($outstanding, 0) ?></div><a href="fees.php">Review fees <i class="bi bi-arrow-up-right"></i></a></article>
</section>

<section class="dashboard-charts">
    <article class="dashboard-panel enrollment-panel"><div class="panel-heading"><div><h3>Student enrollment</h3><p>Admissions over the last 12 months</p></div><span class="panel-tag"><i class="bi bi-circle-fill"></i> Students</span></div><div class="chart-wrap"><canvas id="enrollmentChart" aria-label="Monthly student admissions"></canvas></div></article>
    <article class="dashboard-panel class-panel"><div class="panel-heading"><div><h3>Students by class</h3><p>Current student distribution</p></div></div><?php if (count($classLabels)): ?><div class="class-chart-wrap"><canvas id="classChart" aria-label="Students by class"></canvas></div><div class="class-legend"><?php foreach ($classLabels as $i => $label): ?><div><span style="--legend-color:<?= ['#4263eb','#14b8a6','#f59e0b','#8b5cf6','#ef6b73','#38a3d1','#84cc16','#f97316'][$i % 8] ?>"></span><?= e($label) ?><b><?= number_format($classValues[$i]) ?></b></div><?php endforeach; ?></div><?php else: ?><div class="chart-empty">No class records available yet.</div><?php endif; ?></article>
</section>

<section class="dashboard-panel recent-panel"><div class="panel-heading"><div><h3>Recent students</h3><p>Your latest student registrations</p></div><a class="panel-link" href="students.php">View all students <i class="bi bi-arrow-right"></i></a></div><div class="table-responsive"><table class="table recent-table mb-0"><thead><tr><th>Student</th><th>Class</th><th>Admission date</th><th></th></tr></thead><tbody><?php if ($recentStudents && mysqli_num_rows($recentStudents)): while ($student = mysqli_fetch_assoc($recentStudents)): ?><tr><td><div class="student-cell"><span class="student-avatar"><?= e(strtoupper(substr($student['name'] ?? 'S', 0, 1))) ?></span><span><strong><?= e($student['name']) ?></strong><small><?= e($student['email']) ?></small></span></div></td><td><?= e($student['class_name'] ?: 'Unassigned') ?></td><td><?= $student['created_at'] ? e(date('M j, Y', strtotime($student['created_at']))) : '—' ?></td><td><a class="row-arrow" href="students.php" aria-label="View students"><i class="bi bi-arrow-up-right"></i></a></td></tr><?php endwhile; else: ?><tr><td colspan="4" class="empty-row">No students have been added yet.</td></tr><?php endif; ?></tbody></table></div></section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
    const months = <?= json_encode(array_map(fn($key) => date('M', strtotime($key . '-01')), array_keys($monthly))) ?>;
    const totals = <?= json_encode(array_values($monthly)) ?>;
    const labels = <?= json_encode($classLabels) ?>;
    const values = <?= json_encode($classValues) ?>;
    const colors = ['#4263eb','#14b8a6','#f59e0b','#8b5cf6','#ef6b73','#38a3d1','#84cc16','#f97316'];
    const enrollmentCanvas = document.getElementById('enrollmentChart');
    if (enrollmentCanvas && window.Chart) new Chart(enrollmentCanvas, {type:'line',data:{labels:months,datasets:[{data:totals,borderColor:'#4263eb',backgroundColor:'rgba(66,99,235,.10)',borderWidth:2.5,fill:true,tension:.38,pointRadius:3,pointHoverRadius:5,pointBackgroundColor:'#fff',pointBorderColor:'#4263eb',pointBorderWidth:2}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{displayColors:false,backgroundColor:'#18243a',padding:10,titleFont:{size:12},bodyFont:{size:12},callbacks:{label:c=>` ${c.parsed.y} admissions`}}},scales:{x:{grid:{display:false},border:{display:false},ticks:{color:'#8490a3',font:{size:11},maxRotation:0,autoSkip:true}},y:{beginAtZero:true,ticks:{precision:0,color:'#8490a3',font:{size:11},padding:8},grid:{color:'#edf0f5',drawTicks:false},border:{display:false}}}}});
    const classCanvas = document.getElementById('classChart');
    if (classCanvas && window.Chart && values.length) new Chart(classCanvas, {type:'doughnut',data:{labels,datasets:[{data:values,backgroundColor:labels.map((_,i)=>colors[i%colors.length]),borderWidth:3,borderColor:'#fff',hoverOffset:4}]},options:{responsive:true,maintainAspectRatio:false,cutout:'72%',plugins:{legend:{display:false},tooltip:{backgroundColor:'#18243a',padding:10}}}});
})();
</script>
<?php app_footer(); ?>
