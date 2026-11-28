<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS contact_messages (
        id_message INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        message TEXT NOT NULL,
        lu BOOLEAN DEFAULT FALSE,
        date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_contact_message_read (lu),
        INDEX idx_contact_message_date (date_envoi)
    ) ENGINE=InnoDB'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $messageId = filter_input(INPUT_POST, 'id_message', FILTER_VALIDATE_INT);

    try {
        if ($action === 'read' && $messageId) {
            $statement = $pdo->prepare('UPDATE contact_messages SET lu = 1 WHERE id_message = ?');
            $statement->execute([$messageId]);
            set_flash('success', 'Le message a été marqué comme lu.');
        } elseif ($action === 'delete' && $messageId) {
            $statement = $pdo->prepare('DELETE FROM contact_messages WHERE id_message = ?');
            $statement->execute([$messageId]);
            set_flash('success', 'Le message a été supprimé.');
        }
    } catch (Throwable $exception) {
        error_log('ROVELIA contact message admin failed: ' . $exception->getMessage());
        set_flash('error', 'Impossible de modifier le message.');
    }
    redirect('admin/messages.php');
}

$messages = $pdo->query(
    'SELECT id_message, nom, email, message, lu, date_envoi
     FROM contact_messages ORDER BY date_envoi DESC, id_message DESC'
)->fetchAll();

$pageTitle = 'Messages | Administration ROVELIA';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="dashboard-main"><section class="dashboard-content admin-page-content">
    <div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="serif">Messages reçus</h1>
            <a class="btn-outline-rovelia" href="<?= h(app_url('admin/dashboard.php')) ?>">← Tableau de bord</a>
        </div>
        <div class="row g-3">
            <?php foreach ($messages as $message): ?>
                <div class="col-12">
                    <article class="form-panel <?= (int) $message['lu'] === 0 ? 'border border-danger' : '' ?>">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                            <div>
                                <strong><?= h($message['nom']) ?></strong>
                                <?php if ((int) $message['lu'] === 0): ?>
                                    <span class="badge text-bg-danger ms-2">Nouveau</span>
                                <?php endif; ?>
                                <div class="small text-secondary">
                                    <a href="mailto:<?= h($message['email']) ?>"><?= h($message['email']) ?></a>
                                    · <?= h($message['date_envoi']) ?>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <?php if ((int) $message['lu'] === 0): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="read">
                                        <input type="hidden" name="id_message" value="<?= (int) $message['id_message'] ?>">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Marquer lu</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" onsubmit="return confirm('Supprimer ce message ?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_message" value="<?= (int) $message['id_message'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                                </form>
                            </div>
                        </div>
                        <p class="mb-0" style="white-space:pre-wrap"><?= h($message['message']) ?></p>
                    </article>
                </div>
            <?php endforeach; ?>
            <?php if (!$messages): ?>
                <div class="col-12"><div class="empty-state">Aucun message reçu pour le moment.</div></div>
            <?php endif; ?>
        </div>
    </div>
</div></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
