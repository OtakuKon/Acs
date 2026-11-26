CREATE DATABASE IF NOT EXISTS acs_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE acs_erp;

CREATE TABLE IF NOT EXISTS company_info (
    id INT PRIMARY KEY DEFAULT 1,
    company_name VARCHAR(150) NOT NULL,
    tax_number VARCHAR(50) DEFAULT '',
    phone VARCHAR(50) DEFAULT '',
    address VARCHAR(255) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO company_info (id, company_name, tax_number, phone, address) 
VALUES (1, 'مؤسسة الأفق للتجارة والخياطة', '300123456700003', '777000000', 'صنعاء - شارع الستين');

CREATE TABLE IF NOT EXISTS branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_code VARCHAR(20) NOT NULL UNIQUE,
    branch_name VARCHAR(100) NOT NULL,
    address VARCHAR(200) DEFAULT '',
    is_active TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO branches (branch_code, branch_name, address) VALUES ('BR-01', 'المركز الرئيسي', 'صنعاء');

CREATE TABLE IF NOT EXISTS fiscal_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_name VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_closed TINYINT DEFAULT 0,
    closed_at DATETIME NULL,
    closed_by INT DEFAULT NULL,
    closing_journal_id INT DEFAULT NULL,
    is_current TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO fiscal_periods (id, period_name, start_date, end_date, is_current) 
VALUES (1, 'السنة المالية 2026', '2026-01-01', '2026-12-31', 1);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role VARCHAR(30) DEFAULT 'admin',
    can_add TINYINT DEFAULT 1,
    can_edit TINYINT DEFAULT 1,
    can_delete TINYINT DEFAULT 1,
    can_post TINYINT DEFAULT 1,
    can_unpost TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO users (id, username, password, full_name, role, can_add, can_edit, can_delete, can_post, can_unpost)
VALUES (1, 'admin', 'admin123', 'المدير العام', 'admin', 1, 1, 1, 1, 1);

CREATE TABLE IF NOT EXISTS currencies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    currency_code VARCHAR(10) NOT NULL UNIQUE,
    currency_name VARCHAR(50) NOT NULL,
    exchange_rate DECIMAL(15,4) DEFAULT 1.0000,
    exchange_unit VARCHAR(80) DEFAULT '',
    is_local TINYINT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO currencies (currency_code, currency_name, exchange_rate, is_local) VALUES 
('YER', 'ريال يمني', 1.0000, 1),
('SAR', 'ريال سعودي', 140.0000, 0),
('USD', 'دولار أمريكي', 530.0000, 0);

CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_code VARCHAR(30) NOT NULL UNIQUE,
    account_name VARCHAR(150) NOT NULL,
    account_type ENUM('أصول','خصوم','حقوق ملكية','إيرادات','مصروفات') NOT NULL,
    parent_code VARCHAR(30) DEFAULT NULL,
    is_transactional TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO accounts (account_code, account_name, account_type, is_transactional) VALUES
('1101', 'الصندوق الرئيسي', 'أصول', 1),
('1102', 'البنك / الكريمي', 'أصول', 1),
('1201', 'ذمم العملاء (المدينون)', 'أصول', 1),
('1301', 'مخزون البضاعة (حساب وسيط للمخزون)', 'أصول', 1),
('1302', 'مخزون تحت التشغيل - معمل الخياطة', 'أصول', 1),
('2101', 'ذمم الموردين (الدائنون)', 'خصوم', 1),
('3101', 'رأس المال والأرصدة الافتتاحية', 'حقوق ملكية', 1),
('4101', 'إيرادات المبيعات', 'إيرادات', 1),
('5101', 'تكلفة المبيعات / المشتريات', 'مصروفات', 1),
('5102', 'تسويات وعجز المخزون', 'مصروفات', 1),
('5201', 'مصروفات تشغيل وأجور خياطة', 'مصروفات', 1);

CREATE TABLE IF NOT EXISTS accounting_settings (
    id INT PRIMARY KEY DEFAULT 1,
    cash_account VARCHAR(30) DEFAULT '1101',
    bank_account VARCHAR(30) DEFAULT '1102',
    customers_account VARCHAR(30) DEFAULT '1201',
    suppliers_account VARCHAR(30) DEFAULT '2101',
    inventory_account VARCHAR(30) DEFAULT '1301',
    wip_account VARCHAR(30) DEFAULT '1302',
    sales_account VARCHAR(30) DEFAULT '4101',
    purchases_account VARCHAR(30) DEFAULT '5101',
    adjustment_account VARCHAR(30) DEFAULT '5102',
    opening_account VARCHAR(30) DEFAULT '3101'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO accounting_settings (id) VALUES (1);

CREATE TABLE IF NOT EXISTS partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partner_code VARCHAR(30) NOT NULL UNIQUE,
    partner_name VARCHAR(150) NOT NULL,
    partner_type ENUM('customer','supplier','both') NOT NULL DEFAULT 'customer',
    phone VARCHAR(50) DEFAULT '',
    address VARCHAR(200) DEFAULT '',
    account_code VARCHAR(30) DEFAULT '1201'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO partners (partner_code, partner_name, partner_type, phone, account_code) VALUES
('C-001', 'عميل نقدي عام', 'customer', '000000', '1201'),
('S-001', 'مورد أقمشة الجملة', 'supplier', '771111111', '2101');

CREATE TABLE IF NOT EXISTS warehouses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wh_code VARCHAR(20) NOT NULL UNIQUE,
    wh_name VARCHAR(100) NOT NULL,
    branch_id INT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO warehouses (wh_code, wh_name, branch_id) VALUES 
('WH-01', 'المخزن الرئيسي (الأقمشة)', 1),
('WH-02', 'مخزن المعمل والإنتاج الجاهز', 1);

CREATE TABLE IF NOT EXISTS units_master (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO units_master (unit_name) VALUES ('وار'), ('متر'), ('طاقة'), ('حبة'), ('درزن'), ('كرتون');

CREATE TABLE IF NOT EXISTS item_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(100) NOT NULL UNIQUE,
    notes VARCHAR(255) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO item_groups (group_name, notes) VALUES ('أقمشة خام', 'مواد أولية للخياطة'), ('ملبوسات جاهزة', 'منتجات المعمل');

CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_code VARCHAR(50) NOT NULL UNIQUE,
    item_name VARCHAR(150) NOT NULL,
    group_code VARCHAR(100) DEFAULT 'أقمشة خام',
    unit_code VARCHAR(50) DEFAULT 'وار',
    cost_price DECIMAL(15,2) DEFAULT 0.00,
    sale_price DECIMAL(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS item_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) DEFAULT 1.000,
    sale_price DECIMAL(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS journal_headers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_no VARCHAR(40) NOT NULL UNIQUE,
    voucher_type VARCHAR(50) NOT NULL,
    voucher_date DATE NOT NULL,
    branch_id INT DEFAULT 1,
    period_id INT DEFAULT 1,
    reference_no VARCHAR(50) DEFAULT '',
    description VARCHAR(255) DEFAULT '',
    is_posted TINYINT DEFAULT 0,
    created_by INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS journal_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    header_id INT NOT NULL,
    account_code VARCHAR(30) NOT NULL,
    currency_code VARCHAR(10) DEFAULT 'YER',
    exchange_rate DECIMAL(15,4) DEFAULT 1.0000,
    debit_foreign DECIMAL(15,2) DEFAULT 0.00,
    credit_foreign DECIMAL(15,2) DEFAULT 0.00,
    debit_local DECIMAL(15,2) DEFAULT 0.00,
    credit_local DECIMAL(15,2) DEFAULT 0.00,
    line_notes VARCHAR(255) DEFAULT '',
    FOREIGN KEY (header_id) REFERENCES journal_headers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS invoice_headers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inv_no VARCHAR(40) NOT NULL UNIQUE,
    inv_type ENUM('sales','purchases','sales_return','purchases_return') NOT NULL,
    source_invoice_id INT DEFAULT NULL,
    inv_date DATE NOT NULL,
    partner_id INT DEFAULT NULL,
    wh_id INT DEFAULT 1,
    payment_method ENUM('cash','credit','bank') DEFAULT 'cash',
    currency_code VARCHAR(10) DEFAULT 'YER',
    exchange_rate DECIMAL(15,4) DEFAULT 1.0000,
    total_amount DECIMAL(15,2) DEFAULT 0.00,
    notes VARCHAR(255) DEFAULT '',
    is_posted TINYINT DEFAULT 0,
    journal_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS invoice_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inv_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) DEFAULT 1.000,
    qty DECIMAL(15,3) NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    total DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (inv_id) REFERENCES invoice_headers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS stock_headers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doc_no VARCHAR(40) NOT NULL UNIQUE,
    op_type VARCHAR(50) NOT NULL,
    doc_date DATE NOT NULL,
    wh_id INT DEFAULT 1,
    currency_code VARCHAR(10) DEFAULT 'YER',
    exchange_rate DECIMAL(15,4) DEFAULT 1.0000,
    notes VARCHAR(255) DEFAULT '',
    is_posted TINYINT DEFAULT 0,
    journal_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS inventory_count_headers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    count_no VARCHAR(40) NOT NULL UNIQUE,
    count_date DATE NOT NULL,
    wh_id INT NOT NULL,
    currency_code VARCHAR(10) DEFAULT 'YER',
    exchange_rate DECIMAL(15,4) DEFAULT 1.0000,
    notes VARCHAR(255) DEFAULT '',
    is_reconciled TINYINT DEFAULT 0,
    adjustment_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS inventory_count_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    count_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) DEFAULT 1.000,
    book_qty DECIMAL(15,3) DEFAULT 0.000,
    counted_qty DECIMAL(15,3) NOT NULL,
    cost_price DECIMAL(15,2) DEFAULT 0.00,
    FOREIGN KEY (count_id) REFERENCES inventory_count_headers(id) ON DELETE CASCADE,
    INDEX idx_inventory_count_item (item_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS fiscal_opening_balances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    branch_id INT NOT NULL DEFAULT 1,
    account_code VARCHAR(30) NOT NULL,
    debit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uq_fiscal_opening_account (period_id,branch_id,account_code),
    INDEX idx_fiscal_opening_period (period_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS fiscal_opening_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    branch_id INT NOT NULL DEFAULT 1,
    wh_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    quantity DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    cost_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uq_fiscal_opening_stock (period_id,branch_id,wh_id,item_code,unit_name),
    INDEX idx_fiscal_opening_stock_period (period_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS fiscal_months (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    month_no TINYINT NOT NULL,
    month_start DATE NOT NULL,
    month_end DATE NOT NULL,
    is_closed TINYINT DEFAULT 0,
    closed_at DATETIME NULL,
    closed_by INT DEFAULT NULL,
    UNIQUE KEY uq_fiscal_month (period_id,month_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS stock_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    header_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) DEFAULT 1.000,
    book_qty DECIMAL(15,3) DEFAULT 0.000,
    qty DECIMAL(15,3) NOT NULL,
    cost_price DECIMAL(15,2) DEFAULT 0.00,
    total_cost DECIMAL(15,2) DEFAULT 0.00,
    FOREIGN KEY (header_id) REFERENCES stock_headers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS production_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_no VARCHAR(40) NOT NULL UNIQUE,
    order_date DATE NOT NULL,
    raw_wh_id INT DEFAULT 1,
    fg_wh_id INT DEFAULT 2,
    raw_item_code VARCHAR(50) NOT NULL,
    raw_qty_used DECIMAL(15,3) NOT NULL,
    raw_unit_cost DECIMAL(15,2) NOT NULL,
    labor_cost DECIMAL(15,2) DEFAULT 0.00,
    fg_item_code VARCHAR(50) NOT NULL,
    fg_qty_produced DECIMAL(15,3) NOT NULL,
    fg_unit_cost DECIMAL(15,2) NOT NULL,
    notes VARCHAR(255) DEFAULT '',
    is_posted TINYINT DEFAULT 0,
    journal_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS production_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    qty DECIMAL(15,3) NOT NULL,
    unit_cost DECIMAL(15,2) NOT NULL,
    total_cost DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES production_orders(id) ON DELETE CASCADE,
    INDEX idx_production_materials_item (item_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS embroidery_factories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    factory_code VARCHAR(30) NOT NULL UNIQUE,
    factory_name VARCHAR(150) NOT NULL,
    phone VARCHAR(50) DEFAULT '', notes VARCHAR(255) DEFAULT '', is_active TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS embroidery_orders (
    id INT AUTO_INCREMENT PRIMARY KEY, order_no VARCHAR(40) NOT NULL UNIQUE, order_date DATE NOT NULL,
    currency_code VARCHAR(10) DEFAULT 'YER', factory_id INT NOT NULL, customer_id INT DEFAULT NULL, issue_wh_id INT NOT NULL,
    raw_item_code VARCHAR(50) DEFAULT NULL, raw_unit VARCHAR(50) DEFAULT NULL, raw_factor DECIMAL(10,3) DEFAULT NULL, raw_qty DECIMAL(15,3) DEFAULT NULL, pattern_item_code VARCHAR(50) DEFAULT NULL,
    pattern_name VARCHAR(150) DEFAULT NULL, pattern_unit VARCHAR(50) DEFAULT NULL, pattern_factor DECIMAL(10,3) DEFAULT 1, pattern_qty DECIMAL(15,3) NOT NULL DEFAULT 1, pattern_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    notes VARCHAR(255) DEFAULT '', status ENUM('sent','received','cancelled') DEFAULT 'sent', is_posted TINYINT DEFAULT 0, journal_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_embroidery_factory_status (factory_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS embroidery_order_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    item_name VARCHAR(150) DEFAULT '',
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    qty DECIMAL(15,3) NOT NULL,
    price DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES embroidery_orders(id) ON DELETE CASCADE,
    INDEX idx_embroidery_order_lines_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS embroidery_receipts (
    id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL UNIQUE, receipt_no VARCHAR(40) NOT NULL UNIQUE,
    receipt_date DATE NOT NULL, fabric_wh_id INT NOT NULL, pattern_wh_id INT NOT NULL, embroidered_qty DECIMAL(15,3) NOT NULL,
    returned_qty DECIMAL(15,3) NOT NULL DEFAULT 0, pattern_qty DECIMAL(15,3) NOT NULL, journal_id INT DEFAULT NULL, notes VARCHAR(255) DEFAULT '',
    is_posted TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES embroidery_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
