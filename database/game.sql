-- Migrasi katalog game untuk database yang sudah ada.
-- Aman dijalankan ulang; data game yang sudah ada tidak dihapus atau ditimpa.
BEGIN;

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

CREATE INDEX IF NOT EXISTS idx_game_konsol ON game (konsol);
CREATE INDEX IF NOT EXISTS idx_game_urutan ON game (is_featured DESC, urutan ASC, id ASC);

INSERT INTO game (judul, konsol, is_featured, info_pemain, deskripsi, gambar, gambar_banner, urutan) VALUES
    (
        'EA SPORTS FC 26',
        'ps5',
        TRUE,
        '2-4 Pemain | Kompetitif Lokal & Co-op',
        'Evolusi terbaru waralaba sepak bola EA, rasakan pembaruan fitur favorit penggemar yang membawa Anda dan klub meraih kemenangan.',
        'fc26.jpg',
        'fc26-hero.jpg',
        1
    ),
    (
        'Tekken 8',
        'ps5',
        FALSE,
        '2 Pemain | Kompetitif Lokal',
        'Rasakan babak baru kisah keluarga Mishima dengan mekanik Heat baru yang agresif dan visual memukau berbasis Unreal Engine 5.',
        'tekken8.jpg',
        NULL,
        2
    ),
    (
        'WWE 2K25',
        'ps5',
        FALSE,
        '2-4 Pemain | Kompetitif Lokal & Co-op',
        'Masuki ring gulat dengan jajaran Superstar dan Legenda WWE yang lebih lengkap serta berbagai tipe pertandingan multi-pemain yang seru.',
        'wwe2k25.jpg',
        NULL,
        3
    ),
    (
        'Dragon Ball: Sparking! Zero',
        'ps5',
        FALSE,
        '2-4 Pemain | Kompetitif Lokal',
        'Kendalikan kekuatan dahsyat para petarung terkuat di semesta Dragon Ball dalam pertarungan arena 3D berkecepatan tinggi.',
        'db-sparking-zero.jpg',
        NULL,
        4
    ),
    (
        'Sonic Racing: CrossWorlds',
        'ps5',
        FALSE,
        '2-4 Pemain | Kompetitif Lokal',
        'Balapan melintasi berbagai dimensi dinamis dan lintasan yang berubah-ubah bersama Sonic dan kawan-kawan dalam aksi balap arkade yang cepat.',
        'sonic-racing.jpg',
        NULL,
        5
    ),
    (
        'F1 25',
        'ps5',
        FALSE,
        '2 Pemain | Kompetitif Lokal',
        'Rasakan sensasi Formula 1 dengan pembaruan tim musim 2025, sirkuit autentik, dan balapan satu lawan satu dalam mode layar terbagi (split-screen).',
        'f1-25.jpg',
        NULL,
        6
    ),
    (
        'MotoGP 25',
        'ps5',
        FALSE,
        '2 Pemain | Kompetitif Lokal',
        'Pacu motor Anda hingga batas maksimal di sirkuit resmi MotoGP dengan fisika realistis dan duel layar terbagi lokal yang menegangkan.',
        'motogp25.jpg',
        NULL,
        7
    ),
    (
        'LEGO® Batman™: Legacy of the Dark Knight',
        'ps5',
        FALSE,
        '2 Pemain | Co-op Lokal',
        'Bekerja sama di Kota Gotham dengan mode co-op lokal yang praktis, penuh humor khas LEGO, gadget canggih, dan aksi seru.',
        'lego-batman.jpg',
        NULL,
        8
    ),
    (
        'Split Fiction',
        'ps5',
        FALSE,
        '2 Pemain | Co-op Lokal',
        'Dari kreator pemenang penghargaan It Takes Two, jalani petualangan co-op penuh kejutan melintasi dunia fiksi ilmiah dan fantasi.',
        'split-fiction.jpg',
        NULL,
        9
    ),
    (
        'Bloodstained: Ritual of the Night',
        'ps5',
        FALSE,
        '2 Pemain | Kompetitif Lokal & Co-op',
        'Penerus spiritual seri Castlevania, game aksi RPG bernuansa gotik gelap ini menghadirkan sistem crafting mendalam dan mode multipemain lokal.',
        'bloodstained.jpg',
        NULL,
        10
    ),
    (
        'EA Sports FC 25',
        'ps4',
        TRUE,
        '2-4 Pemain | Kompetitif Lokal & Co-op',
        'Bermain bersama teman di mode favorit Anda dan kelola klub kesayangan menuju kemenangan.||Perombakan taktis menghadirkan kontrol strategis lebih baik dan pergerakan pemain yang semakin realistis layaknya pemain profesional sungguhan.||Nikmati mode 5v5 Rush, cara baru bermain bersama teman di Football Ultimate Team, Clubs, dan Kick-Off dengan pertandingan skala kecil yang cepat.||Data dari liga-liga top dunia menggerakkan lebih dari 19.000 pemain dari 700+ klub autentik dalam bergerak, bermain, dan memenangkan setiap laga.',
        'fc25.jpg',
        'fc25-hero.jpg',
        1
    ),
    (
        'Rocket League',
        'ps4',
        FALSE,
        '2-4 Pemain | Kompetitif Lokal & Co-op',
        'Perpaduan sepak bola gaya arkade dan kekacauan kendaraan dalam pertandingan layar terbagi lokal berkecepatan tinggi dengan mobil yang dapat dikustomisasi.',
        'rocket-league.jpg',
        NULL,
        2
    ),
    (
        'Tony Hawk’s Pro Skater 3 + 4',
        'ps4',
        FALSE,
        '2 Pemain | Kompetitif Lokal',
        'Kembali beraksi di taman skate ikonik dengan trik klasik, skater profesional, serta adu ketangkasan satu lawan satu dalam mode layar terbagi.',
        'thps-3-4.jpg',
        NULL,
        3
    ),
    (
        'Madden NFL 25',
        'ps4',
        FALSE,
        '2-4 Pemain | Kompetitif Lokal & Co-op',
        'Masuki lapangan american football dengan fisika realistis, daftar pemain NFL terbaru, dan pertandingan rivalitas multipemain lokal yang sengit.',
        'madden-nfl-25.jpg',
        NULL,
        4
    ),
    (
        'Gran Turismo 7',
        'ps4',
        FALSE,
        '2 Pemain | Kompetitif Lokal',
        'Nikmati simulator berkendara nyata yang lengkap dengan ratusan mobil ikonik dan balapan lintasan dua pemain dalam mode layar terbagi.',
        'gran-turismo-7.jpg',
        NULL,
        5
    ),
    (
        'Sackboy: A Big Adventure',
        'ps4',
        FALSE,
        '2-4 Pemain | Co-op Lokal',
        'Bergabunglah bersama Sackboy dan teman-teman dalam petualangan platforming 3D penuh warna yang dirancang khusus untuk keseruan main bareng di sofa.',
        'sackboy.jpg',
        NULL,
        6
    ),
    (
        'Minecraft Dungeons',
        'ps4',
        FALSE,
        '2-4 Pemain | Co-op Lokal',
        'Bertarunglah menembus ruang bawah tanah dalam game petualangan aksi klasik yang berlatar di semesta Minecraft.',
        'minecraft-dungeons.jpg',
        NULL,
        7
    ),
    (
        'Sonic Superstars',
        'ps4',
        FALSE,
        '2-4 Pemain | Kompetitif Lokal & Co-op',
        'Jelajahi Kepulauan Northstar yang misterius dalam petualangan platformer aksi 2D klasik Sonic berkecepatan tinggi dengan dukungan co-op lokal hingga 4 pemain.',
        'sonic-superstars.jpg',
        NULL,
        8
    ),
    (
        'Teenage Mutant Ninja Turtles: Shredder’s Revenge',
        'ps4',
        FALSE,
        '2-4 Pemain | Co-op Lokal',
        'Leonardo, Raphael, Donatello, dan Michelangelo beraksi dalam game beat ''em up arkade bergaya pixel-art memukau untuk hingga 4 pemain lokal.',
        'tmnt-shredders-revenge.jpg',
        NULL,
        9
    ),
    (
        'Streets of Rage 4',
        'ps4',
        FALSE,
        '2-4 Pemain | Kompetitif Lokal & Co-op',
        'Seri game aksi pertarungan jalanan klasik kembali dengan visual komik gambar tangan, kombo pukulan bertenaga, dan aksi co-op lokal hingga 4 pemain.',
        'streets-of-rage-4.jpg',
        NULL,
        10
    )
ON CONFLICT (konsol, judul) DO NOTHING;

INSERT INTO room_games (room_id, game_id)
SELECT r.id, g.id
FROM (VALUES
    ('Bilik 01', 'ps4', 'EA Sports FC 25'),
    ('Bilik 01', 'ps4', 'Rocket League'),
    ('Bilik 01', 'ps4', 'Gran Turismo 7'),
    ('Bilik 02', 'ps4', 'EA Sports FC 25'),
    ('Bilik 02', 'ps4', 'Teenage Mutant Ninja Turtles: Shredder’s Revenge'),
    ('Bilik 02', 'ps4', 'Minecraft Dungeons'),
    ('Bilik 05', 'ps4', 'EA Sports FC 25'),
    ('Bilik 05', 'ps4', 'Sackboy: A Big Adventure'),
    ('Bilik 05', 'ps4', 'Streets of Rage 4'),
    ('Bilik 03', 'ps5', 'EA SPORTS FC 26'),
    ('Bilik 03', 'ps5', 'WWE 2K25'),
    ('Bilik 03', 'ps5', 'Dragon Ball: Sparking! Zero'),
    ('Bilik 04', 'ps5', 'EA SPORTS FC 26'),
    ('Bilik 04', 'ps5', 'F1 25'),
    ('Bilik 04', 'ps5', 'MotoGP 25'),
    ('Bilik 06', 'ps5', 'EA SPORTS FC 26'),
    ('Bilik 06', 'ps5', 'Sonic Racing: CrossWorlds'),
    ('Bilik 06', 'ps5', 'Split Fiction')
) AS pilihan(room_name, konsol, judul)
JOIN rooms r ON r.room_name = pilihan.room_name
JOIN game g ON g.konsol = pilihan.konsol AND g.judul = pilihan.judul
ON CONFLICT (room_id, game_id) DO NOTHING;

COMMIT;