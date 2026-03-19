<?php
require_once '../config/config.php';

// Auth check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: login.php"); 
    exit(); 
}

$msg = "";

// 1. ACTION: Create New Editor
if (isset($_POST['create_user'])) {
    $user = trim($_POST['new_user']);
    $pass = password_hash($_POST['new_pass'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'editor')");
    if($stmt->execute([$user, $pass])) {
        // Redirect to prevent duplicate on refresh
        header("Location: admin_dashboard.php?msg=UserCreated");
        exit();
    }
}

// 2. ACTION: Upload & Assign Photo
if (isset($_POST['upload_photo']) && isset($_FILES['photo'])) {
    $desc = $_POST['desc'];
    $editor_id = $_POST['editor_id'];
    $file_ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $file_name = "RAW_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $file_ext;

    if (move_uploaded_file($_FILES['photo']['tmp_name'], "../uploads/unedited/" . $file_name)) {
        $stmt = $pdo->prepare("INSERT INTO images (file_name, description, assigned_to, status) VALUES (?, ?, ?, 'pending')");
        $stmt->execute([$file_name, $desc, $editor_id]);
        
        // Redirect to prevent duplicate on refresh
        header("Location: admin_dashboard.php?msg=UploadSuccess");
        exit();
    }
}

// 3. ACTION: Delete Image & Files
if (isset($_GET['delete_id'])) {
    $stmt = $pdo->prepare("SELECT file_name, edited_file_name FROM images WHERE id = ?");
    $stmt->execute([$_GET['delete_id']]);
    $img = $stmt->fetch();
    if ($img) {
        @unlink("../uploads/unedited/" . $img['file_name']);
        if($img['edited_file_name']) @unlink("../uploads/sorted/" . $img['edited_file_name']);
        $pdo->prepare("DELETE FROM images WHERE id = ?")->execute([$_GET['delete_id']]);
        
        header("Location: admin_dashboard.php?msg=Deleted");
        exit();
    }
}

// Handle alert messages from Redirects
if(isset($_GET['msg'])){
    if($_GET['msg'] == 'UploadSuccess') $msg = "✅ Photo assigned successfully!";
    if($_GET['msg'] == 'UserCreated') $msg = "✅ Editor created successfully!";
    if($_GET['msg'] == 'Deleted') $msg = "🗑️ Record and files removed.";
}

// 4. DATA: Fetch & Grouping
$search = $_GET['search'] ?? '';
$query = "SELECT i.*, u.username as editor_name, u.id as editor_id FROM images i 
          LEFT JOIN users u ON i.assigned_to = u.id 
          WHERE i.description LIKE ? OR u.username LIKE ? 
          ORDER BY u.username ASC, i.id DESC";
$photos = $pdo->prepare($query);
$photos->execute(["%$search%", "%$search%"]);
$photoList = $photos->fetchAll();

$groupedPhotos = [];
foreach ($photoList as $p) {
    $key = $p['editor_name'] ?: 'Unassigned';
    $groupedPhotos[$key][] = $p;
}

$editors = $pdo->query("SELECT id, username FROM users WHERE role = 'editor'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Avurdu Kumara</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #0f172a;
            --card: rgba(30, 41, 59, 0.7);
            --primary: #6366f1;
            --accent: #8b5cf6;
            --success: #10b981;
            --danger: #ef4444;
            --text: #f1f5f9;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 30px;
            background-image: radial-gradient(circle at bottom left, #1e1b4b, transparent);
            min-height: 100vh;
        }

        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { margin: 0; font-size: 24px; }
        .header h1 span { color: var(--primary); font-weight: 400; }

        .btn-logout { text-decoration: none; color: var(--danger); background: rgba(239, 68, 68, 0.1); padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 14px; transition: 0.3s; }
        .btn-logout:hover { background: var(--danger); color: white; }

        .alert { background: var(--card); border-left: 4px solid var(--primary); padding: 15px; border-radius: 8px; margin-bottom: 25px; animation: slideIn 0.4s ease; }
        @keyframes slideIn { from { transform: translateY(-10px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .main-grid { display: grid; grid-template-columns: 350px 1fr; gap: 25px; }

        .card { background: var(--card); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); padding: 25px; border-radius: 16px; height: fit-content; }
        
        h3 { margin-top: 0; margin-bottom: 20px; font-size: 18px; border-left: 3px solid var(--accent); padding-left: 10px; }

        input, select { width: 100%; padding: 12px; margin-bottom: 15px; border-radius: 8px; border: 1px solid #334155; background: #1e293b; color: white; box-sizing: border-box; }
        
        button { width: 100%; padding: 12px; border: none; border-radius: 8px; color: white; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-create { background: var(--accent); }
        .btn-assign { background: var(--primary); }

        .editor-section { background: rgba(255, 255, 255, 0.02); border-radius: 16px; margin-bottom: 25px; padding: 20px; border: 1px solid rgba(255, 255, 255, 0.05); }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        
        .btn-zip { background: var(--success); text-decoration: none; color: white; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 10px; color: #94a3b8; font-size: 12px; text-transform: uppercase; }
        td { padding: 12px 10px; border-bottom: 1px solid rgba(255,255,255,0.03); }
        
        .preview-img { width: 45px; height: 45px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(255,255,255,0.1); }
        
        .status-badge { font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px; }
        .status-submitted { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .status-pending { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }

        .search-container { position: relative; margin-bottom: 20px; }
        .search-input { padding-left: 40px; background: var(--card); }
        .search-icon { position: absolute; left: 15px; top: 15px; color: #64748b; }

        @media (max-width: 1100px) { .main-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <header class="header">
        <h1>📸 Avurdu Kumara <span>Dashboard</span></h1>
        <a href="../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </header>

    <?php if($msg): ?>
        <div class="alert"><i class="fas fa-check-circle"></i> <?= $msg ?></div>
    <?php endif; ?>

    <div class="main-grid">
        <aside class="sidebar">
            <div class="card">
                <h3><i class="fas fa-user-plus"></i> New Editor</h3>
                <form method="POST">
                    <input type="text" name="new_user" placeholder="Username" required>
                    <input type="password" name="new_pass" placeholder="Password" required>
                    <button type="submit" name="create_user" class="btn-create">Create Account</button>
                </form>

                <div style="height: 30px;"></div>

                <h3><i class="fas fa-cloud-upload-alt"></i> Assign Task</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="photo" required>
                    <input type="text" name="desc" placeholder="Task description..." required>
                    <select name="editor_id" required>
                        <option value="" disabled selected>Assign to...</option>
                        <?php foreach($editors as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="upload_photo" class="btn-assign">Assign Task</button>
                </form>
            </div>
        </aside>

        <main class="content">
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Search tasks or editors..." onkeyup="filterContent()">
            </div>

            <div id="editorTasks">
                <?php if(empty($groupedPhotos)): ?>
                    <div class="card" style="text-align:center; opacity:0.5;">No tasks found.</div>
                <?php endif; ?>

                <?php foreach($groupedPhotos as $name => $tasks): ?>
                <div class="editor-section">
                    <div class="section-header">
                        <h2 style="margin:0; font-size:18px;"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($name) ?></h2>
                        <?php if($name !== 'Unassigned'): ?>
                            <a href="download_zip.php?editor_id=<?= $tasks[0]['editor_id'] ?>" class="btn-zip">
                                <i class="fas fa-file-zipper"></i> Download All Edited
                            </a>
                        <?php endif; ?>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>File</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th style="text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($tasks as $p): ?>
                            <tr>
                                <td><img src="../uploads/unedited/<?= $p['file_name'] ?>" class="preview-img"></td>
                                <td style="font-size:14px;"><?= htmlspecialchars($p['description']) ?></td>
                                <td>
                                    <span class="status-badge <?= $p['status'] == 'submitted' ? 'status-submitted' : 'status-pending' ?>">
                                        <?= $p['status'] == 'submitted' ? '<i class="fas fa-check"></i> DONE' : '<i class="fas fa-clock"></i> WAIT' ?>
                                    </span>
                                </td>
                                <td style="text-align:right;">
                                    <?php if($p['edited_file_name']): ?>
                                        <a href="../uploads/sorted/<?= $p['edited_file_name'] ?>" target="_blank" style="color:var(--success); margin-right:15px;"><i class="fas fa-eye"></i></a>
                                    <?php endif; ?>
                                    <a href="?delete_id=<?= $p['id'] ?>" style="color:var(--danger);" onclick="return confirm('Delete permanently?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <script>
        function filterContent() {
            let filter = document.getElementById("searchInput").value.toLowerCase();
            let sections = document.querySelectorAll(".editor-section");
            sections.forEach(s => {
                let text = s.textContent.toLowerCase();
                s.style.display = text.includes(filter) ? "" : "none";
            });
        }
    </script>
</body>
</html>