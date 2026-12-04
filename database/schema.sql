-- MaliPanel veritabanı şeması
-- SQLite ve MySQL/MariaDB ile uyumludur (Installer, MySQL için gerekli dönüşümleri yapar).

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    is_active INTEGER NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL
);

CREATE TABLE companies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title VARCHAR(250) NOT NULL,
    vkn VARCHAR(11) NOT NULL,
    tax_office VARCHAR(120) NULL,
    address VARCHAR(500) NULL,
    district VARCHAR(100) NULL,
    city VARCHAR(100) NULL,
    phone VARCHAR(50) NULL,
    email VARCHAR(190) NULL,
    website VARCHAR(190) NULL,
    iban VARCHAR(40) NULL,
    mersis_no VARCHAR(30) NULL,
    trade_registry_no VARCHAR(30) NULL,
    efatura_prefix VARCHAR(3) NOT NULL DEFAULT 'EFT',
    earsiv_prefix VARCHAR(3) NOT NULL DEFAULT 'EAR',
    paper_prefix VARCHAR(3) NOT NULL DEFAULT 'KGT',
    is_efatura_user INTEGER NOT NULL DEFAULT 1,
    efatura_alias VARCHAR(190) NULL,
    ebelge_provider VARCHAR(30) NOT NULL DEFAULT 'demo',
    ebelge_username VARCHAR(120) NULL,
    ebelge_password VARCHAR(255) NULL,
    ebelge_test_mode INTEGER NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL
);

CREATE TABLE user_companies (
    user_id INTEGER NOT NULL,
    company_id INTEGER NOT NULL,
    PRIMARY KEY (user_id, company_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

CREATE TABLE contacts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NOT NULL,
    type VARCHAR(20) NOT NULL DEFAULT 'musteri',
    title VARCHAR(250) NOT NULL,
    is_person INTEGER NOT NULL DEFAULT 0,
    first_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NULL,
    vkn_tckn VARCHAR(11) NULL,
    tax_office VARCHAR(120) NULL,
    address VARCHAR(500) NULL,
    district VARCHAR(100) NULL,
    city VARCHAR(100) NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'Türkiye',
    phone VARCHAR(50) NULL,
    email VARCHAR(190) NULL,
    iban VARCHAR(40) NULL,
    is_efatura_user INTEGER NOT NULL DEFAULT 0,
    efatura_alias VARCHAR(190) NULL,
    notes VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);
CREATE INDEX idx_contacts_company ON contacts(company_id, title);
CREATE INDEX idx_contacts_vkn ON contacts(company_id, vkn_tckn);

CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NOT NULL,
    code VARCHAR(50) NULL,
    name VARCHAR(250) NOT NULL,
    unit_code VARCHAR(10) NOT NULL DEFAULT 'C62',
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 20,
    sale_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    purchase_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    track_stock INTEGER NOT NULL DEFAULT 1,
    stock_qty DECIMAL(18,4) NOT NULL DEFAULT 0,
    critical_qty DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);
CREATE INDEX idx_products_company ON products(company_id, name);

CREATE TABLE invoices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NOT NULL,
    contact_id INTEGER NOT NULL,
    direction VARCHAR(10) NOT NULL,
    doc_type VARCHAR(10) NOT NULL DEFAULT 'KAGIT',
    profile VARCHAR(20) NOT NULL DEFAULT 'TEMELFATURA',
    invoice_type VARCHAR(20) NOT NULL DEFAULT 'SATIS',
    number VARCHAR(30) NULL,
    uuid VARCHAR(36) NOT NULL,
    issue_date DATE NOT NULL,
    issue_time VARCHAR(8) NOT NULL DEFAULT '00:00:00',
    due_date DATE NULL,
    currency VARCHAR(3) NOT NULL DEFAULT 'TRY',
    notes VARCHAR(2000) NULL,
    withholding_code VARCHAR(10) NULL,
    withholding_rate DECIMAL(5,4) NOT NULL DEFAULT 0,
    exemption_code VARCHAR(10) NULL,
    subtotal DECIMAL(18,2) NOT NULL DEFAULT 0,
    discount_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    line_ext_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    vat_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    withholding_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    grand_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    payable_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    status VARCHAR(10) NOT NULL DEFAULT 'TASLAK',
    ebelge_status VARCHAR(20) NULL,
    ebelge_envelope VARCHAR(64) NULL,
    ebelge_message VARCHAR(500) NULL,
    ebelge_sent_at DATETIME NULL,
    source VARCHAR(20) NOT NULL DEFAULT 'MANUEL',
    created_by INTEGER NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id)
);
CREATE INDEX idx_invoices_company ON invoices(company_id, direction, issue_date);
CREATE INDEX idx_invoices_contact ON invoices(contact_id);
CREATE INDEX idx_invoices_uuid ON invoices(uuid);

CREATE TABLE invoice_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL,
    product_id INTEGER NULL,
    name VARCHAR(300) NOT NULL,
    quantity DECIMAL(18,4) NOT NULL DEFAULT 1,
    unit_code VARCHAR(10) NOT NULL DEFAULT 'C62',
    unit_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate DECIMAL(6,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 20,
    line_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    vat_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
    sort INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
);
CREATE INDEX idx_lines_invoice ON invoice_lines(invoice_id);
CREATE INDEX idx_lines_product ON invoice_lines(product_id);

CREATE TABLE accounts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NOT NULL,
    type VARCHAR(10) NOT NULL DEFAULT 'kasa',
    name VARCHAR(150) NOT NULL,
    bank_name VARCHAR(150) NULL,
    iban VARCHAR(40) NULL,
    currency VARCHAR(3) NOT NULL DEFAULT 'TRY',
    opening_balance DECIMAL(18,2) NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

CREATE TABLE transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NOT NULL,
    account_id INTEGER NOT NULL,
    contact_id INTEGER NULL,
    invoice_id INTEGER NULL,
    type VARCHAR(20) NOT NULL,
    category VARCHAR(100) NULL,
    date DATE NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    description VARCHAR(500) NULL,
    transfer_group VARCHAR(36) NULL,
    created_by INTEGER NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (account_id) REFERENCES accounts(id)
);
CREATE INDEX idx_tx_company ON transactions(company_id, date);
CREATE INDEX idx_tx_contact ON transactions(contact_id);
CREATE INDEX idx_tx_account ON transactions(account_id);

CREATE TABLE number_series (
    company_id INTEGER NOT NULL,
    prefix VARCHAR(3) NOT NULL,
    year INTEGER NOT NULL,
    last_no INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (company_id, prefix, year)
);

CREATE TABLE ebelge_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NOT NULL,
    invoice_id INTEGER NULL,
    action VARCHAR(50) NOT NULL,
    status VARCHAR(20) NULL,
    message VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL
);
CREATE INDEX idx_ebelge_logs ON ebelge_logs(company_id, invoice_id);

-- Demo entegratör için GİB e-Fatura kayıtlı kullanıcı listesi simülasyonu
CREATE TABLE gib_users (
    vkn VARCHAR(11) NOT NULL PRIMARY KEY,
    title VARCHAR(250) NOT NULL,
    alias VARCHAR(190) NOT NULL,
    registered_at DATE NOT NULL
);

CREATE TABLE activity_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NULL,
    user_id INTEGER NULL,
    action VARCHAR(100) NOT NULL,
    details VARCHAR(1000) NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL
);
CREATE INDEX idx_activity ON activity_log(company_id, created_at);

CREATE TABLE login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(190) NULL,
    created_at DATETIME NOT NULL
);
CREATE INDEX idx_login_attempts ON login_attempts(ip, created_at);
