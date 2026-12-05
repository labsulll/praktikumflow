USE praktikumflow;

-- Jalankan sekali pada database yang sudah ada untuk menyimpan NPM dan kelas akun ketua asisten.
ALTER TABLE users
    ADD COLUMN npm VARCHAR(30) NOT NULL DEFAULT '' AFTER name,
    ADD COLUMN class_name VARCHAR(60) NOT NULL DEFAULT '' AFTER npm;
