CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO categories (name)
VALUES
    ('Программирование'),
    ('Иностранные языки'),
    ('Высшая математика');


ALTER TABLE tests
    ADD COLUMN category_id BIGINT UNSIGNED NOT NULL AFTER created_by,
    ADD COLUMN time_limit_minutes INT UNSIGNED NULL AFTER description,

    ADD INDEX idx_tests_category (category_id),
    ADD INDEX idx_tests_created_at (created_at),

    ADD CONSTRAINT fk_tests_category
        FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE RESTRICT,

    ADD CONSTRAINT chk_tests_time_limit
        CHECK (
            time_limit_minutes IS NULL
            OR time_limit_minutes > 0
        );