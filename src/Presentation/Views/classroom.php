<?php
$classPage = page('classes', $classId ? ['class' => $classId] : []);
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
foreach ($posts as $post) {
    if ($teacher && (int) $post['id'] === $editId) {
        $editing = $post;
        break;
    }
}
$showForm = $teacher && $class && ($editing || isset($_GET['compose']));
$classForm = !$class || isset($_GET['class_form']);
?>
<div class="class-shell">
    <aside class="class-nav">
        <h2><span aria-hidden="true">◇</span> Lớp của tôi</h2>
        <nav aria-label="Danh sách lớp">
            <?php foreach ($classes as $item): ?>
                <a href="<?= e(page('classes', ['class' => $item['id']])) ?>" <?= (int) $item['id'] === $classId ? 'aria-current="page"' : '' ?>>
                    <span aria-hidden="true">▱</span> <?= e($item['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <a class="sidebar-action" href="<?= e(page('classes', ['class' => $classId, 'class_form' => 1])) ?>">＋ <?= $teacher ? 'Tạo lớp' : 'Tham gia lớp' ?></a>
        <nav class="sidebar-account" aria-label="Tài khoản">
            <a href="<?= e(page('profile')) ?>">Hồ sơ cá nhân</a>
            <form method="post" action="<?= e(page('classes')) ?>"><?= csrf() ?><button class="text-button" name="action" value="logout">Đăng xuất</button></form>
        </nav>
    </aside>
    <div class="class-main">
        <?php if ($classForm): ?>
            <section class="card editor class-form">
            <h1><span class="feature-icon" aria-hidden="true">＋</span> <?= $teacher ? 'Tạo lớp' : 'Tham gia lớp' ?></h1>
            <p><?= $teacher ? 'Tạo lớp học để đăng thông báo và quản lý học sinh.' : 'Nhập mã lớp do giáo viên cung cấp.' ?></p>
            <form method="post" action="<?= e(page('classes', ['class_form' => 1])) ?>">
                <?= csrf() ?>
                <?php if ($teacher): ?>
                    <label class="field" for="class-name">Tên lớp</label>
                    <input id="class-name" name="name" maxlength="120" value="<?= e($old['name'] ?? '') ?>" required>
                <?php else: ?>
                    <label class="field" for="join-code">Mã lớp gồm 5 chữ số</label>
                    <input id="join-code" name="join_code" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" value="<?= e($old['join_code'] ?? '') ?>" required>
                <?php endif; ?>
                <button class="submit spaced" name="action" value="<?= $teacher ? 'create' : 'join' ?>"><?= $teacher ? 'Tạo lớp' : 'Tham gia lớp' ?></button>
            </form>
            </section>
        <?php else: ?>
            <span class="badge role-badge"><?= $teacher ? 'Giáo viên' : 'Học sinh' ?></span>
            <div class="class-heading">
                <span class="feature-icon" aria-hidden="true">‹/›</span><h1><?= e($class['name']) ?></h1>
                <?php if ($teacher): ?><span class="badge">Mã lớp <strong><?= e($class['join_code']) ?></strong></span><?php endif; ?>
            </div>
            <?php if ($teacher): ?>
                <nav class="tabs" aria-label="Nội dung lớp">
                    <a <?= $tab === 'announcements' ? 'aria-current="page"' : '' ?> href="<?= e($classPage) ?>">Thông báo</a>
                    <a <?= $tab === 'members' ? 'aria-current="page"' : '' ?> href="<?= e(page('classes', ['class' => $classId, 'tab' => 'members'])) ?>">Thành viên</a>
                    <a class="button" href="<?= e(page('classes', ['class' => $classId, 'compose' => 1])) ?>">Đăng thông báo</a>
                </nav>
            <?php endif; ?>

            <?php if ($showForm): ?>
                <section class="card editor">
                    <h2><?= $editing ? 'Sửa thông báo' : 'Đăng thông báo' ?></h2>
                    <form method="post">
                        <?= csrf() ?>
                        <input type="hidden" name="announcement_id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                        <label class="field" for="post-title">Tiêu đề</label>
                        <input id="post-title" name="title" maxlength="180" value="<?= e($old['title'] ?? $editing['title'] ?? '') ?>" required>
                        <label class="field" for="post-content">Nội dung</label>
                        <textarea id="post-content" name="content" rows="6" maxlength="12000" required><?= e($old['content'] ?? $editing['content'] ?? '') ?></textarea>
                        <?php if ($editing): ?>
                            <p class="hint">Người nhận sẽ thấy dấu chưa đọc khi nội dung thay đổi.</p>
                        <?php else: ?>
                            <fieldset class="audience">
                                <legend>Người nhận</legend>
                                <label><input type="radio" name="audience" value="ALL" <?= ($old['audience'] ?? 'ALL') === 'ALL' ? 'checked' : '' ?>> Cả lớp</label>
                                <label><input type="radio" name="audience" value="SELECTED" <?= ($old['audience'] ?? '') === 'SELECTED' ? 'checked' : '' ?>> Chọn học sinh</label>
                            </fieldset>
                            <div class="recipients" data-recipients>
                                <?php if (!$members): ?><p>Lớp chưa có học sinh.</p><?php endif; ?>
                                <?php foreach ($members as $member): ?>
                                    <label><input type="checkbox" name="recipients[]" value="<?= (int) $member['id'] ?>" <?= in_array((string) $member['id'], (array) ($old['recipients'] ?? []), true) ? 'checked' : '' ?>> <?= e($member['full_name']) ?> <small>@<?= e($member['username']) ?></small></label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="actions">
                            <button class="button" name="action" value="save"><?= $editing ? 'Lưu thay đổi' : 'Đăng thông báo' ?></button>
                            <a href="<?= e($classPage) ?>">Hủy</a>
                        </div>
                    </form>
                </section>
            <?php elseif ($tab === 'members'): ?>
                <section class="card">
                    <h2>Thành viên (<?= count($members) ?>)</h2>
                    <?php if (!$members): ?><p>Lớp chưa có học sinh.</p><?php endif; ?>
                    <ul class="members">
                        <?php foreach ($members as $member): ?><li><?= e($member['full_name']) ?><small>@<?= e($member['username']) ?></small></li><?php endforeach; ?>
                    </ul>
                </section>
            <?php else: ?>
                <div class="inbox <?= $opened || (!$teacher && $posts) ? 'has-detail' : '' ?>">
                    <section aria-label="Danh sách thông báo">
                        <?php if (!$posts): ?><p class="card">Chưa có thông báo.</p><?php endif; ?>
                        <?php foreach ($posts as $post): ?>
                            <article class="post <?= $opened && $opened['id'] === $post['id'] ? 'selected' : '' ?>">
                                <span class="feature-icon post-icon" aria-hidden="true">▤</span>
                                <div class="post-copy">
                                <form method="post" action="<?= e($classPage) ?>">
                                    <?= csrf() ?>
                                    <input type="hidden" name="announcement_id" value="<?= (int) $post['id'] ?>">
                                    <button class="post-title" name="action" value="open">
                                        <?php if (!empty($post['unread'])): ?><span class="dot" aria-label="Chưa đọc"></span><?php endif; ?>
                                        <?= e($post['title']) ?>
                                    </button>
                                </form>
                                <p class="post-excerpt"><?= e($post['content']) ?></p>
                                </div>
                                <small class="post-date"><?= e(date('d/m/Y H:i', intdiv((int) $post['updated_at'], 1000000))) ?><?= $post['version'] > 1 ? ' · Đã cập nhật' : '' ?></small>
                                <?php if ($teacher): ?>
                                    <div class="actions">
                                        <span class="badge"><?= $post['audience'] === 'ALL' ? 'Cả lớp' : (int) $post['recipient_count'] . ' học sinh' ?></span>
                                        <a href="<?= e(page('classes', ['class' => $classId, 'edit' => $post['id']])) ?>">Sửa</a>
                                        <form method="post" action="<?= e($classPage) ?>" data-confirm="Bạn có chắc chắn muốn xóa thông báo này?">
                                            <?= csrf() ?>
                                            <input type="hidden" name="announcement_id" value="<?= (int) $post['id'] ?>">
                                            <button class="text-button danger" name="action" value="delete">Xóa</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </section>
                    <?php if ($opened): ?>
                        <article class="card detail"><h2><?= e($opened['title']) ?></h2><small><?= $opened['audience'] === 'ALL' ? 'Cả lớp' : 'Thông báo riêng' ?> · <?= e(date('d/m/Y H:i', intdiv((int) $opened['updated_at'], 1000000))) ?></small><p><?= e($opened['content']) ?></p></article>
                    <?php elseif (!$teacher && $posts): ?>
                        <aside class="card detail detail-empty">Chọn một thông báo để đọc nội dung.</aside>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?php if ($teacher): ?>
<dialog id="delete-dialog" aria-labelledby="delete-title">
    <form method="dialog">
        <h2 id="delete-title">Xác nhận xóa</h2>
        <p>Bạn có chắc chắn muốn xóa thông báo này không?</p>
        <div class="actions"><button class="outline-button" value="cancel" autofocus>Hủy</button><button class="button danger-button" value="confirm">Xóa</button></div>
    </form>
</dialog>
<?php endif; ?>
