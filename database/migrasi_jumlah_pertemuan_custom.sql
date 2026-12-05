USE praktikumflow;

-- Jalankan satu kali setelah migrasi_jadwal_pertemuan.sql pada database lama.
ALTER TABLE booking_materials
    DROP CONSTRAINT chk_booking_material_meetings,
    ADD CONSTRAINT chk_booking_material_meetings
        CHECK (meeting_count BETWEEN 1 AND 10);
