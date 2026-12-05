USE praktikumflow;

-- Jalankan sekali pada database yang sudah ada untuk menambahkan jurusan ke pemesanan.
ALTER TABLE bookings
    ADD COLUMN department_name VARCHAR(120) NOT NULL DEFAULT '' AFTER class_name;
