-- ==========================================================
-- Database schema for Kas HIMATIF
-- Generated from migrations and PRD specifications
-- ==========================================================

-- roles: 2 roles (bendahara, ketua_pengawas)
CREATE TABLE roles (
    id BIGINT NOT NULL AUTO_INCREMENT,
    name VARCHAR(30) NOT NULL,
    display_name VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_name (name)
);

-- users: main user table with role_id FK
CREATE TABLE users (
    id BIGINT NOT NULL AUTO_INCREMENT,
    role_id BIGINT NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
);

-- password_reset_tokens: for password reset functionality
CREATE TABLE password_reset_tokens (
    email VARCHAR(150) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL,
    PRIMARY KEY (email, token),
    CONSTRAINT fk_reset_email FOREIGN KEY (email) REFERENCES users(email) ON DELETE CASCADE
);

-- sessions: Laravel session storage
CREATE TABLE sessions (
    id VARCHAR(36) NOT NULL,
    user_id BIGINT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload TEXT NOT NULL,
    last_activity BIGINT NOT NULL,
    PRIMARY KEY (id),
    INDEX idx_sessions_user_id (user_id),
    INDEX idx_sessions_last_activity (last_activity)
);

-- categories: transaction categories
CREATE TABLE categories (
    id BIGINT NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(12) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT true,
    created_by BIGINT NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_categories_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_categories_type_name (type, LOWER(name))
);

-- transactions: main transaction table
CREATE TABLE transactions (
    id BIGINT NOT NULL AUTO_INCREMENT,
    category_id BIGINT NOT NULL,
    type VARCHAR(12) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    transaction_date DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    status VARCHAR(25) NOT NULL DEFAULT 'draft',
    rejection_reason TEXT NULL,
    created_by BIGINT NOT NULL,
    verified_by BIGINT NULL,
    verified_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_transactions_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transactions_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transactions_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT transactions_status_check CHECK (status IN ('draft', 'menunggu_verifikasi', 'terverifikasi', 'ditolak')),
    CONSTRAINT transactions_type_check CHECK (type IN ('pemasukan', 'pengeluaran')),
    CONSTRAINT transactions_amount_check CHECK (amount > 0),
    INDEX idx_transactions_status_date (status, transaction_date),
    INDEX idx_transactions_type_date (type, transaction_date),
    INDEX idx_transactions_category_id (category_id),
    INDEX idx_transactions_created_by (created_by),
    INDEX idx_transactions_verified_date (transaction_date) WHERE status = 'terverifikasi' AND deleted_at IS NULL
);

-- transaction_attachments: transaction evidence files
CREATE TABLE transaction_attachments (
    id BIGINT NOT NULL AUTO_INCREMENT,
    transaction_id BIGINT NOT NULL,
    original_name VARCHAR(150) NOT NULL,
    stored_name VARCHAR(100) NOT NULL,
    mime_type VARCHAR(50) NOT NULL,
    size_bytes INTEGER NOT NULL,
    uploaded_by BIGINT NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_attachments_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE RESTRICT,
    CONSTRAINT fk_attachments_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_attachments_stored_name (stored_name),
    INDEX idx_attachments_transaction (transaction_id)
);

-- transaction_audit_logs: audit trail for transactions
CREATE TABLE transaction_audit_logs (
    id BIGINT NOT NULL AUTO_INCREMENT,
    transaction_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    action VARCHAR(30) NOT NULL,
    old_values JSONB NULL,
    new_values JSONB NULL,
    reason TEXT NULL,
    created_at TIMESTAMP NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_audit_transactions FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE RESTRICT,
    CONSTRAINT fk_audit_users FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_audit_transaction (transaction_id),
    INDEX idx_audit_user (user_id),
    INDEX idx_audit_created_at (created_at)
);

-- ==========================================================
-- End of schema dump
-- ==========================================================