-- EventSphere schema update for event-type filtering and customer notifications.
-- Run once against an existing eventsphere database.
ALTER TABLE venue_services ADD COLUMN event_type_id INT(10) UNSIGNED NULL DEFAULT NULL AFTER venue_id;
ALTER TABLE event_services ADD COLUMN event_type_id INT(10) UNSIGNED NULL DEFAULT NULL AFTER event_id;
ALTER TABLE venue_services ADD INDEX idx_services_event_type (event_type_id);
ALTER TABLE event_services ADD INDEX idx_event_services_type (event_type_id);
ALTER TABLE venue_services ADD CONSTRAINT fk_venue_services_type FOREIGN KEY (event_type_id) REFERENCES event_types(id) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE event_services ADD CONSTRAINT fk_event_services_type FOREIGN KEY (event_type_id) REFERENCES event_types(id) ON DELETE SET NULL ON UPDATE CASCADE;
CREATE TABLE IF NOT EXISTS notifications (
 id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id INT(10) UNSIGNED NOT NULL, booking_id INT(10) UNSIGNED NULL,
 title VARCHAR(150) NOT NULL, message TEXT NOT NULL,
 type VARCHAR(40) NOT NULL DEFAULT 'booking', is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_notifications_user_read (user_id,is_read,created_at),
 CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
 CONSTRAINT fk_notifications_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
