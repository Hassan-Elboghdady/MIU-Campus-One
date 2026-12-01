<?php
require_once __DIR__ . '/../middleware/auth.php';
$currentUser = requireAuth();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Redirecting… – CampusOne</title>
  <script>
    var dest = 'manager-dashboard.php';
    if (window.location.search) dest += window.location.search;
    window.location.replace(dest);
  </script>

<script>var CURRENT_USER = <?php echo json_encode($currentUser); ?>;</script>
</head>
<body><p>Redirecting to <a href="manager-dashboard.php">Manager Dashboard</a>…</p></body>
</html>