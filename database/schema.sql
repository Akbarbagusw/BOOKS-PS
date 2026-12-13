-- Skema final rental PS. Jalankan pada database baru yang masih kosong.
BEGIN;

CREATE TABLE IF NOT EXISTS admins (
    id       SERIAL PRIMARY KEY,
    nama     VARCHAR(80) NOT NULL,
    username VARCHAR(40) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS rooms (
    id              SERIAL PRIMARY KEY,
    room_name       VARCHAR(50) NOT NULL UNIQUE,
    ps_type         VARCHAR(3) NOT NULL CHECK (ps_type IN ('ps4', 'ps5')),
    description     TEXT NOT NULL DEFAULT '',
    price_per_hours INTEGER NOT NULL
                    CHECK (price_per_hours >= 1000 AND price_per_hours % 1000 = 0),
    capacity        SMALLINT NOT NULL CHECK (capacity BETWEEN 1 AND 20),
    status          VARCHAR(12) NOT NULL DEFAULT 'available'
                    CHECK (status IN ('available', 'inactive'))
);

CREATE TABLE IF NOT EXISTS game (
    id            SERIAL PRIMARY KEY,
    judul         VARCHAR(120) NOT NULL,
    konsol        VARCHAR(10) NOT NULL CHECK (konsol IN ('ps4', 'ps5')),
    is_featured   BOOLEAN NOT NULL DEFAULT FALSE,
    info_pemain   VARCHAR(80) NOT NULL,
    deskripsi     TEXT NOT NULL,
    gambar        VARCHAR(255) NOT NULL DEFAULT '',
    gambar_banner VARCHAR(255),
    urutan        INTEGER NOT NULL DEFAULT 0,
    UNIQUE (konsol, judul)
);

CREATE TABLE IF NOT EXISTS room_games (
    room_id INTEGER NOT NULL REFERENCES rooms(id) ON DELETE CASCADE,
    game_id INTEGER NOT NULL REFERENCES game(id) ON DELETE CASCADE,
    PRIMARY KEY (room_id, game_id)
);

CREATE TABLE IF NOT EXISTS customers (
    id          SERIAL PRIMARY KEY,
    nama        VARCHAR(60) NOT NULL CHECK (length(trim(nama)) BETWEEN 1 AND 60),
    no_telepon  VARCHAR(20) NOT NULL CHECK (no_telepon = '-' OR no_telepon ~ '^08[0-9]{8,11}$'),
    search_vector TSVECTOR GENERATED ALWAYS AS (
        to_tsvector('simple', coalesce(nama, '') || ' ' || coalesce(no_telepon, ''))
    ) STORED
);

CREATE TABLE IF NOT EXISTS bookings (
    id           SERIAL PRIMARY KEY,
    booking_code VARCHAR(24) NOT NULL UNIQUE,
    customer_id  INTEGER NOT NULL REFERENCES customers(id),
    rooms_id     INTEGER NOT NULL REFERENCES rooms(id),
    admin_id     INTEGER REFERENCES admins(id) ON DELETE SET NULL,
    booking_type VARCHAR(12) NOT NULL DEFAULT 'reservation'
                 CHECK (booking_type IN ('reservation', 'walk_in')),
    booking_date DATE NOT NULL,
    start_time   SMALLINT NOT NULL CHECK (start_time BETWEEN 0 AND 23),
    end_time     SMALLINT NOT NULL CHECK (end_time BETWEEN 1 AND 24),
    duration     SMALLINT NOT NULL CHECK (duration BETWEEN 1 AND 14),
    total_price  INTEGER NOT NULL CHECK (total_price > 0),
    status       VARCHAR(12) NOT NULL DEFAULT 'booked'
                 CHECK (status IN ('booked', 'completed', 'cancelled')),
    created_at   TIMESTAMP NOT NULL DEFAULT now(),
    search_vector TSVECTOR GENERATED ALWAYS AS (
        to_tsvector('simple', coalesce(booking_code, ''))
    ) STORED,
    CHECK (end_time > start_time),
    CHECK (end_time - start_time = duration)
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id         BIGSERIAL PRIMARY KEY,
    admin_id   INTEGER REFERENCES admins(id) ON DELETE SET NULL,
    table_name VARCHAR(40) NOT NULL,
    record_id  INTEGER NOT NULL,
    action     VARCHAR(10) NOT NULL CHECK (action IN ('INSERT', 'UPDATE', 'DELETE')),
    old_data   JSONB,
    new_data   JSONB,
    changed_at TIMESTAMP NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_bookings_room_date_time
    ON bookings (rooms_id, booking_date, start_time, end_time);
CREATE INDEX IF NOT EXISTS idx_bookings_date_status
    ON bookings (booking_date, status);
CREATE INDEX IF NOT EXISTS idx_bookings_search ON bookings USING GIN (search_vector);
CREATE INDEX IF NOT EXISTS idx_customers_search ON customers USING GIN (search_vector);
CREATE INDEX IF NOT EXISTS idx_audit_logs_table_record ON audit_logs (table_name, record_id, changed_at DESC);
CREATE INDEX IF NOT EXISTS idx_game_konsol ON game (konsol);
CREATE INDEX IF NOT EXISTS idx_game_urutan ON game (is_featured DESC, urutan ASC, id ASC);

CREATE OR REPLACE FUNCTION catat_perubahan() RETURNS TRIGGER AS $$
DECLARE
    data_lama JSONB;
    data_baru JSONB;
    id_record INTEGER;
BEGIN
    IF TG_OP = 'INSERT' THEN
        data_baru := to_jsonb(NEW);
        id_record := (data_baru ->> 'id')::INTEGER;
    ELSIF TG_OP = 'DELETE' THEN
        data_lama := to_jsonb(OLD);
        id_record := (data_lama ->> 'id')::INTEGER;
    ELSE
        data_lama := to_jsonb(OLD);
        data_baru := to_jsonb(NEW);
        id_record := (data_baru ->> 'id')::INTEGER;
    END IF;

    INSERT INTO audit_logs (admin_id, table_name, record_id, action, old_data, new_data)
    VALUES (
        nullif(current_setting('app.admin_id', true), '')::INTEGER,
        TG_TABLE_NAME,
        id_record,
        TG_OP,
        data_lama,
        data_baru
    );

    IF TG_OP = 'DELETE' THEN
        RETURN OLD;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_rooms_audit ON rooms;
CREATE TRIGGER trg_rooms_audit
AFTER UPDATE ON rooms
FOR EACH ROW EXECUTE FUNCTION catat_perubahan();

CREATE OR REPLACE FUNCTION validasi_jadwal_booking() RETURNS TRIGGER AS $$
BEGIN
    IF NEW.status = 'booked' AND EXISTS (
        SELECT 1
        FROM bookings b
        WHERE b.rooms_id = NEW.rooms_id
          AND b.booking_date = NEW.booking_date
          AND b.status = 'booked'
          AND b.id <> COALESCE(NEW.id, 0)
          AND b.start_time < NEW.end_time
          AND b.end_time > NEW.start_time
    ) THEN
        RAISE EXCEPTION 'Jadwal room sudah berbenturan dengan booking lain'
            USING ERRCODE = '23P01';
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_bookings_check_schedule ON bookings;
CREATE TRIGGER trg_bookings_check_schedule
BEFORE INSERT OR UPDATE OF rooms_id, booking_date, start_time, end_time, status ON bookings
FOR EACH ROW EXECUTE FUNCTION validasi_jadwal_booking();

DROP TRIGGER IF EXISTS trg_bookings_audit ON bookings;
CREATE TRIGGER trg_bookings_audit
AFTER INSERT OR UPDATE OR DELETE ON bookings
FOR EACH ROW EXECUTE FUNCTION catat_perubahan();

INSERT INTO admins (nama, username, password)
VALUES (
    'Admin Utama',
    'admin',
    '$2y$12$AKKgYfHtsG.RFwqKCwFc2.t4pv8jfAfw80JD2OTnHZQhpLGRekKGG'
)
ON CONFLICT (username) DO NOTHING;

INSERT INTO rooms (room_name, ps_type, description, price_per_hours, capacity)
VALUES
    ('Bilik 01', 'ps4', 'Bilik privat PlayStation 4', 10000, 4),
    ('Bilik 02', 'ps4', 'Bilik privat PlayStation 4', 10000, 4),
    ('Bilik 03', 'ps5', 'Bilik privat PlayStation 5', 15000, 4),
    ('Bilik 04', 'ps5', 'Bilik privat PlayStation 5', 15000, 4),
    ('Bilik 05', 'ps4', 'Bilik privat PlayStation 4', 10000, 4),
    ('Bilik 06', 'ps5', 'Bilik privat PlayStation 5', 15000, 4)
ON CONFLICT (room_name) DO NOTHING;

SELECT setval(
    pg_get_serial_sequence('rooms', 'id'),
    COALESCE((SELECT max(id) FROM rooms), 1),
    EXISTS (SELECT 1 FROM rooms)
);
SELECT setval(
    pg_get_serial_sequence('customers', 'id'),
    COALESCE((SELECT max(id) FROM customers), 1),
    EXISTS (SELECT 1 FROM customers)
);
SELECT setval(
    pg_get_serial_sequence('bookings', 'id'),
    COALESCE((SELECT max(id) FROM bookings), 1),
    EXISTS (SELECT 1 FROM bookings)
);

COMMIT;
