<article class="article-content">
    <a class="back-link" href="<?= e(url('blog')) ?>">← Kembali ke jurnal</a>
    <span class="eyebrow"><?= e(format_site_datetime($post['published_at'])) ?> &nbsp; · &nbsp; <?= (int) $post['view_count'] + 1 ?> dibaca</span>
    <h1><?= e($post['title']) ?></h1>
    <p class="article-author">Ditulis oleh <strong><?= e($post['article_author']) ?></strong></p>
    <?php if ($post['featured_image']): ?>
        <div class="article-cover-wrap"<?= $hasMemberAccess ? ' data-double-tap-like' : '' ?>>
            <img class="article-cover" src="<?= e($post['featured_image']) ?>" alt="<?= e($post['image_alt'] ?: $post['title']) ?>">
            <?php if ($hasMemberAccess): ?><span class="double-tap-heart" aria-hidden="true">♥</span><small class="double-tap-hint">Ketuk dua kali untuk suka</small><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($hasMemberAccess): ?>
        <div class="prose"><?= nl2br(e($post['content'])) ?></div>
    <?php else: ?>
        <div class="prose member-article-preview"><?= nl2br(e($articlePreview)) ?></div>
        <div class="member-restriction"><h2>Ingin membaca artikel lengkap?</h2><p>Konten lengkap tersedia untuk member dengan membership aktif.</p><a class="button button-dark" href="<?= e(url(current_user() ? 'membership' : 'register')) ?>"><?= current_user() ? 'Lihat paket membership' : 'Daftar sebagai member' ?> <span>→</span></a></div>
    <?php endif; ?>
</article>

<section class="article-community" id="discussion">
    <div class="community-heading">
        <div><span class="eyebrow">DEPROJEKT CLUB</span><h2>Diskusi komunitas</h2></div>
        <?php if ($hasMemberAccess): ?><span class="community-count"><?= $commentCount ?> komentar</span><?php endif; ?>
    </div>
    <?php if (!$hasMemberAccess): ?>
        <div class="member-restriction"><h2>Gabung percakapan</h2><p>Member dengan membership aktif bisa menyukai artikel, berbagi gambar, dan membalas komentar.</p><a class="button button-dark" href="<?= e(url(current_user() ? 'membership' : 'register')) ?>"><?= current_user() ? 'Lihat paket membership' : 'Daftar sebagai member' ?> <span>→</span></a></div>
    <?php else: ?>
        <div class="community-actions">
            <form class="js-like-form" data-like-kind="post" method="post" action="<?= e(url('article/' . $post['slug'] . '#discussion')) ?>">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle_post_like">
                <button class="community-like<?= $hasLikedPost ? ' is-active' : '' ?>" type="submit" aria-pressed="<?= $hasLikedPost ? 'true' : 'false' ?>"><?= $hasLikedPost ? '♥ Disukai' : '♡ Suka' ?> · <?= $postLikes ?></button>
            </form>
        </div>
        <form class="comment-form" method="post" action="<?= e(url('article/' . $post['slug'] . '#discussion')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_comment">
            <label for="article-comment">Tulis komentar</label>
            <textarea id="article-comment" name="body" rows="3" maxlength="5000" placeholder="Bagikan pendapat atau pertanyaan Anda..."></textarea>
            <div class="comment-form-actions">
                <label class="comment-image-input">Lampirkan gambar <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
                <button class="button button-dark" type="submit">Kirim komentar</button>
            </div>
            <small>JPG, PNG, GIF, atau WebP · maksimal 2 MB. Komentar boleh berupa teks, gambar, atau keduanya.</small>
        </form>
        <?php if ($comments): ?>
            <?php
            $renderComment = function (array $comment) use (&$renderComment, $post): void {
                require __DIR__ . '/partials/article-comment.php';
            };
            ?>
            <div class="comment-thread"><?php foreach ($comments as $comment) { $renderComment($comment); } ?></div>
        <?php else: ?>
            <div class="empty-state">Belum ada komentar. Jadilah yang pertama memulai percakapan.</div>
        <?php endif; ?>
    <?php endif; ?>
</section>
