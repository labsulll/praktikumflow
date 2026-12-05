CREATE DATABASE IF NOT EXISTS praktikumflow
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE praktikumflow;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    npm VARCHAR(30) NOT NULL DEFAULT '',
    class_name VARCHAR(60) NOT NULL DEFAULT '',
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'ketua_asisten') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE buildings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    location VARCHAR(180) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE rooms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    building_id BIGINT UNSIGNED NOT NULL,
    floor SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    name VARCHAR(100) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    is_lab TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_room_location (building_id, floor, name),
    CONSTRAINT fk_rooms_building FOREIGN KEY (building_id) REFERENCES buildings(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE facilities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE room_facilities (
    room_id BIGINT UNSIGNED NOT NULL,
    facility_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (room_id, facility_id),
    CONSTRAINT fk_room_facilities_room FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_room_facilities_facility FOREIGN KEY (facility_id) REFERENCES facilities(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE semesters (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    starts_on DATE NOT NULL,
    ends_on DATE NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_semester_dates CHECK (ends_on >= starts_on)
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    room_id BIGINT UNSIGNED NOT NULL,
    semester_id BIGINT UNSIGNED NOT NULL,
    course_name VARCHAR(150) NOT NULL,
    class_name VARCHAR(60) NOT NULL,
    department_name VARCHAR(120) NOT NULL,
    day_of_week ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_booking_time CHECK (end_time > start_time),
    KEY idx_booking_conflict (room_id, semester_id, day_of_week, status, start_time, end_time),
    KEY idx_booking_user (user_id, created_at),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_semester FOREIGN KEY (semester_id) REFERENCES semesters(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE booking_materials (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL,
    material_name VARCHAR(150) NOT NULL,
    meeting_count TINYINT UNSIGNED NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL,
    KEY idx_booking_materials_order (booking_id, sort_order),
    CONSTRAINT chk_booking_material_meetings CHECK (meeting_count BETWEEN 1 AND 10),
    CONSTRAINT fk_booking_materials_booking FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE booking_meetings (
    booking_id BIGINT UNSIGNED NOT NULL,
    meeting_number TINYINT UNSIGNED NOT NULL,
    week_number TINYINT UNSIGNED NOT NULL,
    scheduled_date DATE NOT NULL,
    PRIMARY KEY (booking_id, meeting_number),
    UNIQUE KEY uq_booking_meeting_week (booking_id, week_number),
    KEY idx_booking_meeting_date (scheduled_date, booking_id),
    CONSTRAINT fk_booking_meetings_booking FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE complaints (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    room_id BIGINT UNSIGNED NOT NULL,
    category VARCHAR(80) NOT NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    reported_at DATE NOT NULL,
    status ENUM('reported', 'processing', 'handling', 'resolved') NOT NULL DEFAULT 'reported',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_complaints_status (status, reported_at),
    KEY idx_complaints_user (user_id, reported_at),
    CONSTRAINT fk_complaints_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_complaints_room FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Kata sandi kedua akun demo: PraktikumFlow2026.
-- Hash dibuat dengan password_hash() (bcrypt). Ganti sebelum memakai data nyata.
INSERT INTO users (id, name, email, password, role) VALUES
(1, 'Admin PraktikumFlow', 'admin@praktikumflow.local', '$2y$10$8hni9JMuGhWNIh.FkvIpO.YJAyhmTzQfE/1GMfgGjcbko6O9F7Uw2', 'admin'),
(2, 'Ketua Asisten Demo', 'ketua@praktikumflow.local', '$2y$10$8hni9JMuGhWNIh.FkvIpO.YJAyhmTzQfE/1GMfgGjcbko6O9F7Uw2', 'ketua_asisten');

INSERT INTO buildings (id, name, location) VALUES
(1, 'Gedung 1', 'Kampus utama');

INSERT INTO rooms (id, building_id, floor, name, capacity, is_lab) VALUES
(1, 1, 2, 'Lab 121', 30, 1),
(2, 1, 2, 'Lab 122', 24, 1),
(3, 1, 2, 'Ruang 123', 20, 0);

INSERT INTO facilities (id, name) VALUES
(1, 'Komputer'),
(2, 'AC'),
(3, 'Proyektor'),
(4, 'Papan tulis'),
(5, 'Spidol'),
(6, 'Penghapus'),
(7, 'Isi spidol'),
(8, 'Stapler');

INSERT INTO room_facilities (room_id, facility_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8),
(2, 1), (2, 2), (2, 4), (2, 5), (2, 6);

INSERT INTO semesters (id, name, starts_on, ends_on, is_active) VALUES
(1, '2026/2027 Ganjil', '2026-08-01', '2027-01-31', 0),
(2, '2026/2027 Genap', '2027-02-01', '2027-07-31', 1);

INSERT INTO bookings (user_id, room_id, semester_id, course_name, class_name, department_name, day_of_week, start_time, end_time, status) VALUES
(2, 1, 1, 'Pemrograman Web', '3KA31', 'Sistem Informasi', 'Senin', '10:00:00', '12:00:00', 'pending');

INSERT INTO booking_materials (booking_id, material_name, meeting_count, sort_order) VALUES
(1, 'Pemrograman Web', 3, 1);

INSERT INTO booking_meetings (booking_id, meeting_number, week_number, scheduled_date) VALUES
(1, 1, 3, '2026-08-17'),
(1, 2, 4, '2026-08-24'),
(1, 3, 5, '2026-08-31');

INSERT INTO complaints (user_id, room_id, category, title, description, reported_at, status) VALUES
(2, 1, 'Proyektor', 'Proyektor tidak menampilkan gambar', 'Lampu proyektor menyala, tetapi tidak ada tampilan dari komputer pengajar.', CURRENT_DATE(), 'reported');
