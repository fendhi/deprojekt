ALTER TABLE blog_comments
    ADD COLUMN parent_comment_id BIGINT UNSIGNED NULL AFTER post_id,
    ADD COLUMN image_path VARCHAR(1000) NULL AFTER body,
    ADD CONSTRAINT fk_blog_comments_parent FOREIGN KEY (parent_comment_id) REFERENCES blog_comments(id) ON DELETE CASCADE,
    ADD INDEX idx_blog_comments_post_status_created (post_id, status, created_at),
    ADD INDEX idx_blog_comments_parent (parent_comment_id);

CREATE TABLE blog_post_likes (
    post_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id, user_id),
    CONSTRAINT fk_blog_post_likes_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_blog_post_likes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_blog_post_likes_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE blog_comment_likes (
    comment_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (comment_id, user_id),
    CONSTRAINT fk_blog_comment_likes_comment FOREIGN KEY (comment_id) REFERENCES blog_comments(id) ON DELETE CASCADE,
    CONSTRAINT fk_blog_comment_likes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_blog_comment_likes_user (user_id)
) ENGINE=InnoDB;
