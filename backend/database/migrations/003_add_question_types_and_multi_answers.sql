ALTER TABLE questions
    ADD COLUMN question_type ENUM(
        'single_choice',
        'multiple_choice',
        'text'
    ) NOT NULL DEFAULT 'single_choice' AFTER question_text,
    ADD COLUMN correct_answer_text VARCHAR(500) NULL AFTER question_type;

ALTER TABLE user_answers
    ADD COLUMN text_answer VARCHAR(500) NULL AFTER answer_option_id;

CREATE TABLE user_answer_options (
    user_answer_id BIGINT UNSIGNED NOT NULL,
    answer_option_id BIGINT UNSIGNED NOT NULL,

    PRIMARY KEY (user_answer_id, answer_option_id),
    INDEX idx_user_answer_options_option (answer_option_id),

    CONSTRAINT fk_user_answer_options_answer
        FOREIGN KEY (user_answer_id)
        REFERENCES user_answers(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_user_answer_options_option
        FOREIGN KEY (answer_option_id)
        REFERENCES answer_options(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
