<?php
// admin/includes/header.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Nextflix</title>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        /* Emergency fallback */
        body {
            margin: 0;
            padding: 0;
            background: red !important; /* TEMPORARY - agar yeh dikhe toh CSS load ho rahi hai */
        }
        
        /* Force sidebar white */
        .admin-sidebar {
            background: white !important;
            color: #e50914 !important;
        }
        
        /* Force main area black */
        .admin-main {
            background: #141414 !important;
            color: white !important;
        }
    </style>
</head>
<body>
    <!-- Debug Message -->
    <div style="position: fixed; top: 10px; right: 10px; background: yellow; color: black; padding: 10px; z-index: 9999; display: none;" id="debugMsg">
        CSS Loaded: admin.css
    </div>
    
    <script>
        // Show debug message if CSS loads
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('debugMsg').style.display = 'block';
            setTimeout(() => {
                document.getElementById('debugMsg').style.display = 'none';
            }, 3000);
        });
    </script>