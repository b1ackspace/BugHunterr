<?php
require_once 'init.php';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = trim($_GET['search'] ?? '');

$where = "";
$params = [];
if ($search !== '') {
    $where = "WHERE b.title LIKE ? OR b.description LIKE ?";
    $params = ["%$search%", "%$search%"];
}

$countStmt = $db->prepare("SELECT COUNT(*) FROM bugs b $where");
$countStmt->execute($params);
$totalBugs = $countStmt->fetchColumn();
$totalPages = ceil($totalBugs / $limit);

$sql = "SELECT b.*, p.code AS project_code, r.name AS reporter_name, r.user_id AS reporter_id, a.name AS assignee_name, a.user_id AS assignee_id
    FROM bugs b
    LEFT JOIN projects p ON b.project_id = p.project_id
    LEFT JOIN users r ON b.reporter_id = r.user_id
    LEFT JOIN users a ON b.assignee_id = a.user_id
    $where ORDER BY b.bug_id DESC LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$bugs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Все баги — BugHunter</title>
    <link rel="stylesheet" href="style.css">
    <script src="theme.js"></script>
</head>
<body>
<div class="container">
    <?php renderHeader($currentUser); ?>

    <div class="card">
        <h3>Доска багов (<?= $totalBugs ?>)</h3>
        
        <!-- Форма поиска -->
        <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px;">
            <input type="text" name="search" placeholder="Поиск по названию или описанию..." value="<?= htmlspecialchars($search) ?>" style="flex:1;">
            <button type="submit" class="btn-green" style="padding: 10px 20px;">Найти</button>
        </form>

        <?php if (empty($bugs)): ?>
            <p>Багов не найдено. <a href="bug_create.php">Создайте первый!</a></p>
        <?php else: ?>
            <?php foreach ($bugs as $bug): ?>
                <div class="bug-item">
                    <div class="bug-header">
                        <div>
                            <a href="bug_view.php?id=<?= $bug['bug_id'] ?>" style="color: var(--accent); font-weight: 800; text-decoration: none;">#<?= $bug['bug_id'] ?> [<?= htmlspecialchars($bug['project_code']) ?>]</a>
                            <span class="bug-title"><?= htmlspecialchars($bug['title']) ?></span>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <span class="badge prio-<?= $bug['priority'] ?>"><?= $bug['priority'] ?></span>
                            <span class="badge status-badge"><?= $bug['status'] ?></span>
                        </div>
                    </div>
                    <p class="bug-meta">
                    Автор: 
                    <a href="profile.php?id=<?= $bug['reporter_id'] ?>"><b><?= htmlspecialchars($bug['reporter_name']) ?></b></a> 
                    &nbsp;•&nbsp;
                    Инженер: 
                    <?php if ($bug['assignee_id']): ?>
                      <a href="profile.php?id=<?= $bug['assignee_id'] ?>"><b><?= htmlspecialchars($bug['assignee_name']) ?></b></a>
                    <?php else: ?>
                      <b>Не назначен</b>
                    <?php endif; ?>
                    </p>
                    <div style="text-align: right;">
                        <a href="bug_view.php?id=<?= $bug['bug_id'] ?>" class="btn-green" style="padding: 6px 12px; font-size: 13px;">Открыть</a>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Пагинация -->
            <?php if ($totalPages > 1): ?>
                <div style="margin-top: 20px; display: flex; justify-content: center; gap: 5px;">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" 
                           style="padding: 8px 14px; border: 1px solid var(--input-border); border-radius: 8px; text-decoration: none; color: var(--text-main); <?= ($i === $page) ? 'background: var(--accent); color: white; border-color: var(--accent);' : '' ?>">
                           <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>
</div>
</body>
</html>