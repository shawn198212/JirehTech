CREATE TABLE quotation_sequences (
    period CHAR(7) PRIMARY KEY,
    last_number INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quotations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quotation_no VARCHAR(32) NOT NULL UNIQUE,
    quotation_date DATE NOT NULL,
    due_date VARCHAR(100) NOT NULL,
    customer_name VARCHAR(200) NOT NULL,
    customer_location VARCHAR(200) NOT NULL DEFAULT '',
    attention VARCHAR(200) NOT NULL DEFAULT '',
    work_completed TEXT NOT NULL,
    payment_notes TEXT NOT NULL,
    important_notes TEXT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    tax DECIMAL(12,2) NOT NULL DEFAULT 0,
    grand_total DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('Draft','Sent','Accepted','Paid','Cancelled') NOT NULL DEFAULT 'Draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_quotation_date (quotation_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quotation_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quotation_id BIGINT UNSIGNED NOT NULL,
    line_no INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    quantity VARCHAR(40) NOT NULL,
    unit_price DECIMAL(12,2) NULL,
    display_amount VARCHAR(60) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_quotation_items_quotation
        FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
    INDEX idx_quotation_id (quotation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
