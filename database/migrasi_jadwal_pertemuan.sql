USE praktikumflow;

CREATE TABLE IF NOT EXISTS booking_materials (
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

CREATE TABLE IF NOT EXISTS booking_meetings (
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

-- Pengajuan lama tetap memakai jadwal berulang sampai batas maksimum minggu 13.
INSERT IGNORE INTO booking_meetings (booking_id, meeting_number, week_number, scheduled_date)
SELECT b.id,
       CASE WHEN calendar.week_number < 10 THEN calendar.week_number - 2 ELSE calendar.week_number - 3 END,
       calendar.week_number,
       DATE_ADD(
           s.starts_on,
           INTERVAL (
               (calendar.week_number - 1) * 7
               + MOD(FIELD(b.day_of_week, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')
                   - 1 - WEEKDAY(s.starts_on) + 7, 7)
           ) DAY
       )
FROM bookings b
JOIN semesters s ON s.id = b.semester_id
CROSS JOIN (
    SELECT 3 AS week_number UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL
    SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL
    SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13
) AS calendar
WHERE DATE_ADD(
          s.starts_on,
          INTERVAL (
              (calendar.week_number - 1) * 7
              + MOD(FIELD(b.day_of_week, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')
                  - 1 - WEEKDAY(s.starts_on) + 7, 7)
          ) DAY
      ) <= s.ends_on;
