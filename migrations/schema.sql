-- =========================================================
-- MadaPapeterie — Schéma SQLite
-- ETU003939 — Base de données
-- =========================================================

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------
-- Table clients (Étape 6)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    email       TEXT    NOT NULL UNIQUE,
    phone       TEXT    NOT NULL,
    address     TEXT,
    city        TEXT,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT    NOT NULL DEFAULT (datetime('now')),

    CHECK (length(trim(name))  BETWEEN 1 AND 120),
    CHECK (email LIKE '%_@_%._%'),
    CHECK (length(trim(phone)) BETWEEN 6 AND 20)
);

CREATE INDEX IF NOT EXISTS idx_customers_name  ON customers(name);
CREATE INDEX IF NOT EXISTS idx_customers_email ON customers(email);