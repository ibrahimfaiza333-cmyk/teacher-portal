<?php
require_once '../includes/auth.php';
include '../includes/header.php';
?>
<div class="container mt-4">
    <div class="card shadow-sm p-4 bg-white rounded">
        <h2 class="text-primary mb-4">
            <?php 
            $currentPage = basename($_SERVER['PHP_SELF'], '.php');
            if($currentPage == 'notices') echo '?? Student Notices';
            if($currentPage == 'assignments') echo '?? My Assignments';
            if($currentPage == 'attendance') echo '? View Attendance';
            if($currentPage == 'grades') echo '?? My Grades';
            ?>
        </h2>
        <hr>
        <div class="alert alert-info">
            ?? Welcome! No records found for <?php echo ucfirst($currentPage); ?> at this moment.
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
