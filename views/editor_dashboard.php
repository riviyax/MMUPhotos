<?php
require_once '../config/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'editor') { header("Location: login.php"); exit(); }

$userId = $_SESSION['user_id'];
$msg = "";

// 1. ACTION: Submit Edited Photo
if (isset($_FILES['edited_photo'])) {
    $img_id = $_POST['image_id'];
    $file_name = "DONE_" . time() . "_" . basename($_FILES['edited_photo']['name']);
    if (move_uploaded_file($_FILES['edited_photo']['tmp_name'], "../uploads/sorted/" . $file_name)) {
        $stmt = $pdo->prepare("UPDATE images SET edited_file_name = ?, status = 'submitted' WHERE id = ? AND assigned_to = ?");
        $stmt->execute([$file_name, $img_id, $userId]);
        $msg = "✅ Submission successful!";
    }
}

// 2. DATA: Search & Fetch
$search = $_GET['search'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM images WHERE assigned_to = ? AND description LIKE ? ORDER BY id DESC");
$stmt->execute([$userId, "%$search%"]);
$myTasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editor Dashboard | Avurdu Kumara</title>
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.7);
            --primary: #6366f1;
            --success: #10b981;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            margin: 0;
            padding: 40px;
            background-image: radial-gradient(circle at top right, #1e1b4b, transparent);
            min-height: 100vh;
        }

        /* Header Styling */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .header h1 {
            font-weight: 700;
            letter-spacing: -1px;
            margin: 0;
        }

        .logout-link {
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 600;
            transition: color 0.3s;
            padding: 8px 16px;
            border-radius: 8px;
            background: rgba(255,255,255,0.05);
        }

        .logout-link:hover {
            color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }

        /* Search Bar */
        .search-container {
            position: relative;
            max-width: 600px;
            margin-bottom: 40px;
        }

        .search-input {
            width: 100%;
            background: var(--card-bg);
            border: 1px solid #334155;
            padding: 15px 20px 15px 45px;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2);
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        /* Gallery Grid */
        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .p-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .p-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .image-container {
            position: relative;
            height: 200px;
        }

        .image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card-content {
            padding: 20px;
        }

        .card-content h4 {
            margin: 0 0 10px 0;
            font-size: 18px;
            color: var(--text-main);
        }

        .download-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-pending { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .status-submitted { background: rgba(16, 185, 129, 0.1); color: var(--success); }

        /* Custom File Input */
        .file-upload-wrapper {
            margin-top: 15px;
        }

        input[type="file"] {
            display: block;
            width: 100%;
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 10px;
        }

        input[type="file"]::file-selector-button {
            background: #334155;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-right: 10px;
            transition: background 0.3s;
        }

        input[type="file"]::file-selector-button:hover {
            background: #475569;
        }

        .btn-submit {
            width: 100%;
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.3s;
        }

        .btn-update {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-submit:hover {
            opacity: 0.9;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 30px;
            border: 1px solid var(--success);
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>🎨 Welcome, <?= htmlspecialchars($_SESSION['username']) ?></h1>
        <a href="../logout.php" class="logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <form method="GET" class="search-container">
        <i class="fas fa-search search-icon"></i>
        <input type="text" name="search" class="search-input" placeholder="Search for event photos..." value="<?= htmlspecialchars($search) ?>">
    </form>

    <?php if($msg): ?>
        <div class="alert-success">
            <i class="fas fa-check-circle"></i> <?= $msg ?>
        </div>
    <?php endif; ?>

    <div class="gallery">
        <?php foreach($myTasks as $t): ?>
        <div class="p-card">
            <div class="image-container">
                <img src="../uploads/unedited/<?= $t['file_name'] ?>" alt="Event Photo">
            </div>
            
            <div class="card-content">
                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                    <h4><?= htmlspecialchars($t['description']) ?></h4>
                    <?php if($t['status'] == 'submitted'): ?>
                        <span class="status-badge status-submitted"><i class="fas fa-check"></i> Submitted</span>
                    <?php else: ?>
                        <span class="status-badge status-pending"><i class="fas fa-clock"></i> Pending</span>
                    <?php endif; ?>
                </div>

                <a href="../uploads/unedited/<?= $t['file_name'] ?>" download class="download-link">
                    <i class="fas fa-cloud-download-alt"></i> Download Raw Image
                </a>

                <div class="file-upload-wrapper">
                    <?php if($t['status'] != 'submitted'): ?>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="image_id" value="<?= $t['id'] ?>">
                            <input type="file" name="edited_photo" required>
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-upload"></i> Upload Finished
                            </button>
                        </form>
                    <?php else: ?>
                        <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 10px;">
                            <i class="fas fa-info-circle"></i> Need to re-upload? Submit a new version below.
                        </p>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="image_id" value="<?= $t['id'] ?>">
                            <input type="file" name="edited_photo" required>
                            <button type="submit" class="btn-submit btn-update">
                                <i class="fas fa-sync-alt"></i> Update Final File
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</body>
</html>