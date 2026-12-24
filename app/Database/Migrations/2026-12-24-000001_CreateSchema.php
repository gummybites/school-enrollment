<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The whole schema, written as plain MySQL so constraints are visible.
 */
class CreateSchema extends Migration
{
    private const TABLES = [
        'installments', 'assessment_lines', 'assessments', 'enrollment_subjects', 'enrollments',
        'sections', 'student_grades', 'subject_prerequisites', 'subjects', 'fee_items',
        'payment_plans', 'users', 'students', 'programs', 'terms',
    ];

    public function up(): void
    {
        foreach ([
            'CREATE TABLE terms (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(20) NOT NULL UNIQUE,
                name VARCHAR(80) NOT NULL,
                starts_on DATE NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 0
            )',
            'CREATE TABLE programs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(20) NOT NULL UNIQUE,
                name VARCHAR(120) NOT NULL
            )',
            "CREATE TABLE students (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                student_no VARCHAR(20) NULL UNIQUE,
                first_name VARCHAR(60) NOT NULL,
                middle_name VARCHAR(60) NOT NULL DEFAULT '',
                last_name VARCHAR(60) NOT NULL,
                birth_date DATE NOT NULL,
                sex ENUM('F','M') NOT NULL,
                email VARCHAR(120) NOT NULL DEFAULT '',
                contact_no VARCHAR(30) NOT NULL DEFAULT '',
                address VARCHAR(200) NOT NULL DEFAULT '',
                program_id INT UNSIGNED NOT NULL,
                year_level TINYINT UNSIGNED NOT NULL DEFAULT 1,
                scholarship_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
                status ENUM('active','inactive') NOT NULL DEFAULT 'active',
                KEY (last_name, first_name),
                FOREIGN KEY (program_id) REFERENCES programs (id),
                CHECK (scholarship_percent <= 100)
            )",
            "CREATE TABLE users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(40) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                full_name VARCHAR(120) NOT NULL,
                role ENUM('admin','registrar','student') NOT NULL,
                student_id INT UNSIGNED NULL UNIQUE,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                FOREIGN KEY (student_id) REFERENCES students (id)
            )",
            'CREATE TABLE payment_plans (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(60) NOT NULL UNIQUE,
                down_percent TINYINT UNSIGNED NOT NULL,
                installment_count TINYINT UNSIGNED NOT NULL,
                discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
                CHECK (down_percent <= 100),
                CHECK (discount_percent <= 100)
            )',
            "CREATE TABLE fee_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                term_id INT UNSIGNED NOT NULL,
                name VARCHAR(80) NOT NULL,
                basis ENUM('per_unit','per_lab_unit','fixed') NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                UNIQUE (term_id, name),
                FOREIGN KEY (term_id) REFERENCES terms (id),
                CHECK (amount >= 0)
            )",
            'CREATE TABLE subjects (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(20) NOT NULL UNIQUE,
                title VARCHAR(120) NOT NULL,
                units TINYINT UNSIGNED NOT NULL,
                lab_units TINYINT UNSIGNED NOT NULL DEFAULT 0
            )',
            'CREATE TABLE subject_prerequisites (
                subject_id INT UNSIGNED NOT NULL,
                prerequisite_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (subject_id, prerequisite_id),
                FOREIGN KEY (subject_id) REFERENCES subjects (id),
                FOREIGN KEY (prerequisite_id) REFERENCES subjects (id)
            )',
            "CREATE TABLE student_grades (
                student_id INT UNSIGNED NOT NULL,
                subject_id INT UNSIGNED NOT NULL,
                term_id INT UNSIGNED NOT NULL,
                grade DECIMAL(3,2) NULL,
                remarks ENUM('passed','failed','incomplete') NOT NULL,
                PRIMARY KEY (student_id, subject_id, term_id),
                FOREIGN KEY (student_id) REFERENCES students (id),
                FOREIGN KEY (subject_id) REFERENCES subjects (id),
                FOREIGN KEY (term_id) REFERENCES terms (id)
            )",
            'CREATE TABLE sections (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                term_id INT UNSIGNED NOT NULL,
                subject_id INT UNSIGNED NOT NULL,
                code VARCHAR(20) NOT NULL,
                instructor VARCHAR(120) NOT NULL,
                days VARCHAR(30) NOT NULL,
                start_time TIME NOT NULL,
                end_time TIME NOT NULL,
                room VARCHAR(30) NOT NULL,
                capacity SMALLINT UNSIGNED NOT NULL,
                enrolled_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                UNIQUE (term_id, subject_id, code),
                FOREIGN KEY (term_id) REFERENCES terms (id),
                FOREIGN KEY (subject_id) REFERENCES subjects (id),
                CONSTRAINT sections_within_capacity CHECK (enrolled_count <= capacity),
                CHECK (start_time < end_time)
            )',
            "CREATE TABLE enrollments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                student_id INT UNSIGNED NOT NULL,
                term_id INT UNSIGNED NOT NULL,
                status ENUM('draft','assessed','cancelled') NOT NULL DEFAULT 'draft',
                UNIQUE (student_id, term_id),
                FOREIGN KEY (student_id) REFERENCES students (id),
                FOREIGN KEY (term_id) REFERENCES terms (id)
            )",
            'CREATE TABLE enrollment_subjects (
                enrollment_id INT UNSIGNED NOT NULL,
                section_id INT UNSIGNED NOT NULL,
                subject_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (enrollment_id, section_id),
                UNIQUE (enrollment_id, subject_id),
                FOREIGN KEY (enrollment_id) REFERENCES enrollments (id),
                FOREIGN KEY (section_id) REFERENCES sections (id),
                FOREIGN KEY (subject_id) REFERENCES subjects (id)
            )',
            'CREATE TABLE assessments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                enrollment_id INT UNSIGNED NOT NULL UNIQUE,
                plan_id INT UNSIGNED NOT NULL,
                total_units SMALLINT UNSIGNED NOT NULL,
                gross DECIMAL(10,2) NOT NULL,
                discount DECIMAL(10,2) NOT NULL,
                total DECIMAL(10,2) NOT NULL,
                assessed_at DATETIME NOT NULL,
                FOREIGN KEY (enrollment_id) REFERENCES enrollments (id),
                FOREIGN KEY (plan_id) REFERENCES payment_plans (id)
            )',
            'CREATE TABLE assessment_lines (
                assessment_id INT UNSIGNED NOT NULL,
                line_no SMALLINT UNSIGNED NOT NULL,
                label VARCHAR(120) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                PRIMARY KEY (assessment_id, line_no),
                FOREIGN KEY (assessment_id) REFERENCES assessments (id) ON DELETE CASCADE
            )',
            'CREATE TABLE installments (
                assessment_id INT UNSIGNED NOT NULL,
                seq TINYINT UNSIGNED NOT NULL,
                label VARCHAR(40) NOT NULL,
                due_date DATE NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                PRIMARY KEY (assessment_id, seq),
                FOREIGN KEY (assessment_id) REFERENCES assessments (id) ON DELETE CASCADE
            )',
        ] as $sql) {
            $this->db->query($sql);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$table}");
        }
    }
}
