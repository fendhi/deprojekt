<article class="community-comment">
    <div class="comment-meta">
        <strong><?= e($comment['display_name']) ?></strong>
        <time datetime="<?= e(format_site_datetime($comment['created_at'], DATE_ATOM)) ?>"><?= e(format_site_datetime($comment['created_at'], 'd M Y, H:i')) ?></time>
    </div>
    <?php if (!empty($comment['deleted_at'])): ?>
        <div class="comment-deleted">
            <p>Komentar ini telah dihapus.</p>
            <time datetime="<?= e(format_site_datetime($comment['deleted_at'], DATE_ATOM)) ?>">Dihapus pada <?= e(format_site_datetime($comment['deleted_at'], 'd M Y, H:i')) ?></time>
        </div>
    <?php else: ?>
        <?php if ($comment['body'] !== ''): ?><p class="comment-body"><?= nl2br(e($comment['body'])) ?></p><?php endif; ?>
        <?php if ($comment['image_path']): ?><a class="comment-image-link" href="<?= e(url($comment['image_path'])) ?>" target="_blank" rel="noopener"><img class="comment-image" src="<?= e(url($comment['image_path'])) ?>" alt="Gambar komentar dari <?= e($comment['display_name']) ?>" loading="lazy"></a><?php endif; ?>
        <div class="comment-actions">
            <form class="js-like-form" data-like-kind="comment" method="post" action="<?= e(url('article/' . $post['slug'] . '#discussion')) ?>">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle_comment_like">
                <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                <button class="comment-like<?= (bool) $comment['liked_by_user'] ? ' is-active' : '' ?>" type="submit" aria-pressed="<?= (bool) $comment['liked_by_user'] ? 'true' : 'false' ?>"><?= (bool) $comment['liked_by_user'] ? '♥' : '♡' ?> Suka · <?= (int) $comment['like_count'] ?></button>
            </form>
            <?php if (current_user() && (int) ($comment['user_id'] ?? 0) === (int) current_user()['id']): ?>
                <button class="comment-manage-button" type="button" data-comment-dialog-open="edit-comment-<?= (int) $comment['id'] ?>">Edit</button>
                <dialog class="comment-modal" id="edit-comment-<?= (int) $comment['id'] ?>" aria-labelledby="edit-comment-title-<?= (int) $comment['id'] ?>">
                    <div class="comment-modal-content">
                        <div class="comment-modal-header">
                            <h2 id="edit-comment-title-<?= (int) $comment['id'] ?>">Edit komentar</h2>
                            <button class="comment-modal-close" type="button" data-comment-dialog-close aria-label="Tutup">×</button>
                        </div>
                        <form method="post" action="<?= e(url('article/' . $post['slug'] . '#discussion')) ?>" enctype="multipart/form-data">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="edit_comment">
                            <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                            <label><span class="visually-hidden">Edit komentar</span><textarea name="body" rows="4" maxlength="5000"><?= e($comment['body']) ?></textarea></label>
                            <?php if ($comment['image_path']): ?><label class="comment-remove-image"><input type="checkbox" name="remove_image" value="1"> Hapus gambar yang terlampir</label><?php endif; ?>
                            <div class="comment-form-actions">
                                <label class="comment-image-input">Ganti gambar <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
                                <button class="button button-dark" type="submit">Simpan perubahan</button>
                            </div>
                        </form>
                    </div>
                </dialog>
                <button class="comment-manage-button is-destructive" type="button" data-comment-dialog-open="delete-comment-<?= (int) $comment['id'] ?>">Hapus</button>
                <dialog class="comment-modal comment-delete-modal" id="delete-comment-<?= (int) $comment['id'] ?>" aria-labelledby="delete-comment-title-<?= (int) $comment['id'] ?>">
                    <div class="comment-modal-content">
                        <div class="comment-modal-header">
                            <h2 id="delete-comment-title-<?= (int) $comment['id'] ?>">Hapus komentar?</h2>
                            <button class="comment-modal-close" type="button" data-comment-dialog-close aria-label="Tutup">×</button>
                        </div>
                        <p>Komentar akan disembunyikan, tetapi balasan tetap ada. Waktu penghapusan akan ditampilkan di diskusi.</p>
                        <form method="post" action="<?= e(url('article/' . $post['slug'] . '#discussion')) ?>" class="comment-modal-actions">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_comment">
                            <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                            <button class="comment-modal-cancel" type="button" data-comment-dialog-close>Batal</button>
                            <button class="comment-modal-confirm" type="submit">Ya, hapus</button>
                        </form>
                    </div>
                </dialog>
            <?php endif; ?>
            <details class="comment-reply">
                <summary>Balas</summary>
                <form method="post" action="<?= e(url('article/' . $post['slug'] . '#discussion')) ?>" enctype="multipart/form-data">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add_comment">
                    <input type="hidden" name="parent_comment_id" value="<?= (int) $comment['id'] ?>">
                    <label><span class="visually-hidden">Tulis balasan</span><textarea name="body" rows="2" maxlength="5000" placeholder="Tulis balasan..."></textarea></label>
                    <div class="comment-form-actions">
                        <label class="comment-image-input">Lampirkan gambar <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
                        <button class="button button-dark" type="submit">Kirim balasan</button>
                    </div>
                </form>
            </details>
        </div>
    <?php endif; ?>
    <?php if ($comment['replies']): ?><div class="comment-replies"><?php foreach ($comment['replies'] as $reply) { $renderComment($reply); } ?></div><?php endif; ?>
</article>
