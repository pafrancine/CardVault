-- card vault db for cis 334 final
-- logins for testing: alice / Password123!  bob / Password123!  admin / Admin123!

CREATE DATABASE IF NOT EXISTS card_vault
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE card_vault;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS cards;
DROP TABLE IF EXISTS binders;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- users table
CREATE TABLE users (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    username      VARCHAR(30)      NOT NULL,
    email         VARCHAR(190)     NOT NULL,
    password_hash VARCHAR(255)     NOT NULL,
    role          ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- binders table
CREATE TABLE binders (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED  NOT NULL,
    title       VARCHAR(100)  NOT NULL,
    description TEXT          NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_binders_user (user_id),
    KEY idx_binders_created (created_at),
    CONSTRAINT fk_binders_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cards table, condition is NM LP MP HP or DMG
CREATE TABLE cards (
    id               INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    binder_id        INT UNSIGNED   NOT NULL,
    name             VARCHAR(150)   NOT NULL,
    set_code         VARCHAR(10)    NOT NULL,
    set_name         VARCHAR(100)   NOT NULL,
    collector_number VARCHAR(20)    NULL,
    rarity           ENUM('common','uncommon','rare','mythic') NOT NULL DEFAULT 'common',
    card_condition   ENUM('NM','LP','MP','HP','DMG')           NOT NULL DEFAULT 'NM',
    is_foil          TINYINT(1)     NOT NULL DEFAULT 0,
    quantity         INT UNSIGNED   NOT NULL DEFAULT 1,
    price            DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    notes            VARCHAR(255)   NULL,
    created_at       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cards_binder (binder_id),
    KEY idx_cards_name (name),
    KEY idx_cards_set (set_code),
    CONSTRAINT fk_cards_binder FOREIGN KEY (binder_id) REFERENCES binders (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_cards_quantity CHECK (quantity >= 1),
    CONSTRAINT chk_cards_price    CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- test data
INSERT INTO users (id, username, email, password_hash, role, created_at) VALUES
(1, 'alice', 'alice@example.com', '$2y$10$5kAY4kZkKgCvLdcu7.drzOIPJJ4HfedwF2PpYE2zBVCXAnV43ze3a', 'user', '2026-09-02 14:12:00'),
(2, 'bob', 'bob@example.com', '$2y$10$On/bX.SodLAb7s5B23gkWOrSBWLUVdxVgRdadVLW3yfSEW/gCbP2i', 'user', '2026-09-05 09:40:00'),
(3, 'admin', 'admin@example.com', '$2y$10$FGRGnQvdfv5PjFpIfnC76uoAl8NqFXJxkDb.VmqR0KW5V0eASrfwi', 'admin', '2026-09-01 08:00:00');

INSERT INTO binders (id, user_id, title, description, created_at, updated_at) VALUES
(1, 1, 'MH3 Trade Binder', 'Modern Horizons 3 singles I''m willing to trade or sell. Everything here is NM unless noted. Flares and medallions move fast, ask before they''re gone.', '2026-09-03 10:05:00', '2026-09-03 10:05:00'),
(2, 1, 'Old School Revised', 'Revised (3rd Edition) cards from my dad''s collection. Mostly played condition; the dual lands are the crown jewels.', '2026-09-04 18:22:00', '2026-09-04 18:22:00'),
(3, 1, 'Commander Staples', 'Reprints from Commander Masters and Tales of Middle-earth that every EDH deck seems to want.', '2026-09-10 12:00:00', '2026-09-10 12:00:00'),
(4, 1, 'Eldraine & Bloomburrow Standard', 'Standard-legal rares and mythics from Wilds of Eldraine and Bloomburrow.', '2026-09-18 20:15:00', '2026-09-18 20:15:00'),
(5, 1, 'Bulk Rares Box', 'Cheap rares nobody asks for, but somebody always needs one for a Cube.', '2026-10-01 11:30:00', '2026-10-01 11:30:00'),
(6, 1, 'Neon Dynasty Lands', 'The channel lands from Kamigawa: Neon Dynasty, kept aside for deck building.', '2026-10-12 16:45:00', '2026-10-12 16:45:00'),
(7, 2, 'Duskmourn Mythics', 'Pulled from two collector boosters of Duskmourn: House of Horror.', '2026-09-07 13:00:00', '2026-09-07 13:00:00'),
(8, 2, 'Thunder Junction Playset', 'Outlaws of Thunder Junction cards for my Boros aggro list.', '2026-09-14 09:10:00', '2026-09-14 09:10:00'),
(9, 2, 'Dominaria United Picks', 'Prerelease pulls and a few pickups from the LGS.', '2026-09-22 19:30:00', '2026-09-22 19:30:00'),
(10, 2, 'Double Masters Hits', 'Double Masters 2022 box opening results. The Mana Drain pull paid for the box.', '2026-10-05 15:05:00', '2026-10-05 15:05:00'),
(11, 2, 'War of the Spark Walkers', 'Planeswalkers from War of the Spark, a few are stamped.', '2026-10-20 21:00:00', '2026-10-20 21:00:00'),
(12, 3, 'Store Display Case', 'High-value singles that live in the glass case at the counter. Not for trade, cash only.', '2026-09-01 09:00:00', '2026-09-01 09:00:00'),
(13, 3, 'Murders at Karlov Manor', 'Set box leftovers from the MKM release weekend.', '2026-09-28 14:20:00', '2026-09-28 14:20:00'),
(14, 3, 'Foundations Commons & Uncommons', 'Playables for the beginner decks we build for new players.', '2026-11-02 10:00:00', '2026-11-02 10:00:00');

INSERT INTO cards (binder_id, name, set_code, set_name, collector_number, rarity, card_condition, is_foil, quantity, price, notes, created_at, updated_at) VALUES
(1, 'Flare of Denial', 'MH3', 'Modern Horizons 3', '51', 'rare', 'NM', 0, 2, 14.50, NULL, '2026-09-03 10:05:00', '2026-09-03 10:05:00'),
(1, 'Ocelot Pride', 'MH3', 'Modern Horizons 3', '38', 'mythic', 'NM', 0, 1, 42.00, NULL, '2026-09-04 10:15:00', '2026-09-04 10:15:00'),
(1, 'Phlage, Titan of Fire''s Fury', 'MH3', 'Modern Horizons 3', '236', 'mythic', 'NM', 0, 1, 22.00, NULL, '2026-09-05 10:25:00', '2026-09-05 10:25:00'),
(1, 'Ajani, Nacatl Pariah', 'MH3', 'Modern Horizons 3', '237', 'rare', 'NM', 0, 2, 9.75, NULL, '2026-09-06 10:35:00', '2026-09-06 10:35:00'),
(1, 'Nadu, Winged Wisdom', 'MH3', 'Modern Horizons 3', '193', 'rare', 'NM', 0, 1, 6.00, 'Banned in Modern, still a Commander favourite', '2026-09-07 10:45:00', '2026-09-07 10:45:00'),
(1, 'Emrakul, the World Anew', 'MH3', 'Modern Horizons 3', '1', 'mythic', 'NM', 0, 1, 11.00, NULL, '2026-09-08 10:55:00', '2026-09-08 10:55:00'),
(1, 'Ugin''s Labyrinth', 'MH3', 'Modern Horizons 3', '229', 'rare', 'NM', 0, 3, 7.50, NULL, '2026-09-09 11:05:00', '2026-09-09 11:05:00'),
(1, 'Shifting Woodland', 'MH3', 'Modern Horizons 3', '226', 'rare', 'NM', 0, 2, 3.25, NULL, '2026-09-03 11:15:00', '2026-09-03 11:15:00'),
(1, 'Arena of Glory', 'MH3', 'Modern Horizons 3', '216', 'rare', 'NM', 0, 1, 9.00, NULL, '2026-09-04 11:25:00', '2026-09-04 11:25:00'),
(1, 'Sink into Stupor', 'MH3', 'Modern Horizons 3', '72', 'uncommon', 'NM', 0, 4, 2.50, NULL, '2026-09-05 11:35:00', '2026-09-05 11:35:00'),
(1, 'Galvanic Discharge', 'MH3', 'Modern Horizons 3', '120', 'common', 'NM', 0, 4, 1.25, NULL, '2026-09-06 11:45:00', '2026-09-06 11:45:00'),
(1, 'Writhing Chrysalis', 'MH3', 'Modern Horizons 3', '206', 'common', 'NM', 0, 4, 0.50, NULL, '2026-09-07 11:55:00', '2026-09-07 11:55:00'),
(1, 'Eladamri, Korvecdal', 'MH3', 'Modern Horizons 3', '150', 'mythic', 'NM', 0, 1, 3.00, NULL, '2026-09-08 12:05:00', '2026-09-08 12:05:00'),
(1, 'Tamiyo, Inquisitive Student', 'MH3', 'Modern Horizons 3', '75', 'mythic', 'NM', 0, 1, 10.00, NULL, '2026-09-09 12:15:00', '2026-09-09 12:15:00'),
(1, 'Ral, Monsoon Mage', 'MH3', 'Modern Horizons 3', '138', 'mythic', 'NM', 0, 1, 7.00, NULL, '2026-09-03 12:25:00', '2026-09-03 12:25:00'),
(1, 'Harbinger of the Seas', 'MH3', 'Modern Horizons 3', '56', 'rare', 'NM', 0, 2, 4.00, NULL, '2026-09-04 12:35:00', '2026-09-04 12:35:00'),
(1, 'Jet Medallion', 'MH3', 'Modern Horizons 3', '293', 'rare', 'NM', 0, 1, 8.50, NULL, '2026-09-05 12:45:00', '2026-09-05 12:45:00'),
(1, 'Ruby Medallion', 'MH3', 'Modern Horizons 3', '295', 'rare', 'NM', 0, 1, 6.50, NULL, '2026-09-06 12:55:00', '2026-09-06 12:55:00'),
(1, 'Pearl Medallion', 'MH3', 'Modern Horizons 3', '294', 'rare', 'NM', 0, 1, 5.00, NULL, '2026-09-07 13:05:00', '2026-09-07 13:05:00'),
(1, 'Sapphire Medallion', 'MH3', 'Modern Horizons 3', '296', 'rare', 'NM', 0, 1, 7.00, NULL, '2026-09-08 13:15:00', '2026-09-08 13:15:00'),
(1, 'Emerald Medallion', 'MH3', 'Modern Horizons 3', '292', 'rare', 'NM', 0, 1, 6.00, NULL, '2026-09-09 13:25:00', '2026-09-09 13:25:00'),
(1, 'Phelia, Exuberant Shepherd', 'MH3', 'Modern Horizons 3', '39', 'rare', 'LP', 0, 1, 3.50, 'Small nick on the back edge', '2026-09-03 13:35:00', '2026-09-03 13:35:00'),
(1, 'Guide of Souls', 'MH3', 'Modern Horizons 3', '33', 'rare', 'NM', 0, 2, 4.50, NULL, '2026-09-04 13:45:00', '2026-09-04 13:45:00'),
(1, 'Wight of the Reliquary', 'MH3', 'Modern Horizons 3', '244', 'rare', 'NM', 0, 1, 2.00, NULL, '2026-09-05 13:55:00', '2026-09-05 13:55:00'),
(1, 'Six', 'MH3', 'Modern Horizons 3', '172', 'rare', 'NM', 0, 1, 5.50, NULL, '2026-09-06 14:05:00', '2026-09-06 14:05:00'),
(1, 'Springheart Nantuko', 'MH3', 'Modern Horizons 3', '173', 'rare', 'NM', 0, 1, 6.00, NULL, '2026-09-07 14:15:00', '2026-09-07 14:15:00'),
(1, 'Necrodominance', 'MH3', 'Modern Horizons 3', '101', 'mythic', 'NM', 0, 1, 24.00, NULL, '2026-09-08 14:25:00', '2026-09-08 14:25:00'),
(1, 'Psychic Frog', 'MH3', 'Modern Horizons 3', '249', 'rare', 'NM', 1, 1, 18.00, 'Foil', '2026-09-09 14:35:00', '2026-09-09 14:35:00'),
(1, 'Toxic Deluge', 'MH3', 'Modern Horizons 3', '112', 'rare', 'NM', 0, 1, 12.00, NULL, '2026-09-03 14:45:00', '2026-09-03 14:45:00'),
(1, 'Consign to Memory', 'MH3', 'Modern Horizons 3', '47', 'uncommon', 'NM', 0, 3, 1.75, NULL, '2026-09-04 14:55:00', '2026-09-04 14:55:00'),
(2, 'Serra Angel', '3ED', 'Revised Edition', '37', 'uncommon', 'MP', 0, 1, 8.00, 'Whitening on the corners', '2026-09-06 23:22:00', '2026-09-06 23:22:00'),
(2, 'Shivan Dragon', '3ED', 'Revised Edition', '175', 'rare', 'LP', 0, 1, 18.00, NULL, '2026-09-07 23:32:00', '2026-09-07 23:32:00'),
(2, 'Wrath of God', '3ED', 'Revised Edition', '46', 'rare', 'MP', 0, 1, 12.00, NULL, '2026-09-08 23:42:00', '2026-09-08 23:42:00'),
(2, 'Birds of Paradise', '3ED', 'Revised Edition', '187', 'rare', 'LP', 0, 1, 24.00, NULL, '2026-09-09 23:52:00', '2026-09-09 23:52:00'),
(2, 'Underground Sea', '3ED', 'Revised Edition', '287', 'rare', 'LP', 0, 1, 520.00, 'Graded-worthy, kept in a toploader', '2026-09-11 00:02:00', '2026-09-11 00:02:00'),
(2, 'Tundra', '3ED', 'Revised Edition', '285', 'rare', 'MP', 0, 1, 260.00, NULL, '2026-09-05 00:12:00', '2026-09-05 00:12:00'),
(2, 'Sol Ring', '3ED', 'Revised Edition', '270', 'uncommon', 'HP', 0, 1, 15.00, 'Heavy play wear but no creases', '2026-09-06 00:22:00', '2026-09-06 00:22:00'),
(2, 'Demonic Tutor', '3ED', 'Revised Edition', '105', 'uncommon', 'LP', 0, 1, 45.00, NULL, '2026-09-07 00:32:00', '2026-09-07 00:32:00'),
(2, 'Lightning Bolt', '3ED', 'Revised Edition', '162', 'common', 'MP', 0, 4, 3.50, NULL, '2026-09-08 00:42:00', '2026-09-08 00:42:00'),
(3, 'Jeweled Lotus', 'CMM', 'Commander Masters', '396', 'mythic', 'NM', 0, 1, 65.00, NULL, '2026-09-14 18:30:00', '2026-09-14 18:30:00'),
(3, 'The Ur-Dragon', 'CMM', 'Commander Masters', '366', 'mythic', 'NM', 0, 1, 30.00, NULL, '2026-09-15 18:40:00', '2026-09-15 18:40:00'),
(3, 'Rhystic Study', 'CMM', 'Commander Masters', '110', 'rare', 'NM', 0, 2, 32.00, NULL, '2026-09-16 18:50:00', '2026-09-16 18:50:00'),
(3, 'Smothering Tithe', 'CMM', 'Commander Masters', '52', 'rare', 'NM', 0, 1, 20.00, NULL, '2026-09-10 19:00:00', '2026-09-10 19:00:00'),
(3, 'Fierce Guardianship', 'CMM', 'Commander Masters', '86', 'rare', 'NM', 0, 1, 28.00, NULL, '2026-09-11 19:10:00', '2026-09-11 19:10:00'),
(3, 'Deflecting Swat', 'CMM', 'Commander Masters', '216', 'rare', 'NM', 0, 1, 26.00, NULL, '2026-09-12 19:20:00', '2026-09-12 19:20:00'),
(3, 'The One Ring', 'LTR', 'The Lord of the Rings: Tales of Middle-earth', '246', 'mythic', 'NM', 0, 1, 58.00, NULL, '2026-09-13 19:30:00', '2026-09-13 19:30:00'),
(3, 'Orcish Bowmasters', 'LTR', 'The Lord of the Rings: Tales of Middle-earth', '103', 'rare', 'NM', 0, 2, 27.00, NULL, '2026-09-14 19:40:00', '2026-09-14 19:40:00'),
(4, 'Beseech the Mirror', 'WOE', 'Wilds of Eldraine', '82', 'mythic', 'NM', 0, 1, 14.00, NULL, '2026-09-24 04:05:00', '2026-09-24 04:05:00'),
(4, 'Virtue of Persistence', 'WOE', 'Wilds of Eldraine', '115', 'mythic', 'NM', 0, 1, 8.00, NULL, '2026-09-25 04:15:00', '2026-09-25 04:15:00'),
(4, 'Agatha''s Soul Cauldron', 'WOE', 'Wilds of Eldraine', '242', 'mythic', 'NM', 0, 1, 22.00, NULL, '2026-09-19 04:25:00', '2026-09-19 04:25:00'),
(4, 'Up the Beanstalk', 'WOE', 'Wilds of Eldraine', '198', 'uncommon', 'NM', 0, 4, 1.50, NULL, '2026-09-20 04:35:00', '2026-09-20 04:35:00'),
(4, 'Ral, Crackling Wit', 'BLB', 'Bloomburrow', '226', 'mythic', 'NM', 0, 1, 6.00, NULL, '2026-09-21 04:45:00', '2026-09-21 04:45:00'),
(4, 'Season of Loss', 'BLB', 'Bloomburrow', '108', 'mythic', 'NM', 0, 1, 5.00, NULL, '2026-09-22 04:55:00', '2026-09-22 04:55:00'),
(4, 'Heartfire Hero', 'BLB', 'Bloomburrow', '138', 'uncommon', 'NM', 0, 4, 2.00, NULL, '2026-09-23 05:05:00', '2026-09-23 05:05:00'),
(4, 'Fountainport', 'BLB', 'Bloomburrow', '253', 'rare', 'NM', 0, 1, 6.50, NULL, '2026-09-24 05:15:00', '2026-09-24 05:15:00'),
(5, 'Doorkeeper Thrull', 'MKM', 'Murders at Karlov Manor', '10', 'rare', 'NM', 0, 3, 0.75, NULL, '2026-10-07 20:40:00', '2026-10-07 20:40:00'),
(5, 'Restless Vinestalk', 'WOE', 'Wilds of Eldraine', '260', 'rare', 'NM', 0, 2, 0.50, NULL, '2026-10-01 20:50:00', '2026-10-01 20:50:00'),
(5, 'Mosswood Dreadknight', 'WOE', 'Wilds of Eldraine', '231', 'rare', 'LP', 0, 2, 1.00, NULL, '2026-10-02 21:00:00', '2026-10-02 21:00:00'),
(5, 'Darkstar Augur', 'BLB', 'Bloomburrow', '90', 'rare', 'NM', 0, 1, 0.75, NULL, '2026-10-03 21:10:00', '2026-10-03 21:10:00'),
(5, 'Valley Questcaller', 'BLB', 'Bloomburrow', '39', 'rare', 'NM', 0, 2, 1.25, NULL, '2026-10-04 21:20:00', '2026-10-04 21:20:00'),
(5, 'Caustic Bronco', 'OTJ', 'Outlaws of Thunder Junction', '115', 'rare', 'NM', 0, 1, 1.50, NULL, '2026-10-05 21:30:00', '2026-10-05 21:30:00'),
(6, 'Boseiju, Who Endures', 'NEO', 'Kamigawa: Neon Dynasty', '266', 'rare', 'NM', 0, 2, 32.00, NULL, '2026-10-18 02:55:00', '2026-10-18 02:55:00'),
(6, 'Otawara, Soaring City', 'NEO', 'Kamigawa: Neon Dynasty', '271', 'rare', 'NM', 0, 1, 24.00, NULL, '2026-10-19 03:05:00', '2026-10-19 03:05:00'),
(6, 'Fable of the Mirror-Breaker', 'NEO', 'Kamigawa: Neon Dynasty', '141', 'rare', 'NM', 0, 1, 10.00, 'Not a land, but it lives with them', '2026-10-13 03:15:00', '2026-10-13 03:15:00'),
(7, 'Overlord of the Hauntwoods', 'DSK', 'Duskmourn: House of Horror', '191', 'mythic', 'NM', 0, 1, 18.00, NULL, '2026-09-08 23:40:00', '2026-09-08 23:40:00'),
(7, 'Screaming Nemesis', 'DSK', 'Duskmourn: House of Horror', '153', 'mythic', 'NM', 0, 1, 20.00, NULL, '2026-09-09 23:50:00', '2026-09-09 23:50:00'),
(7, 'Valgavoth, Terror Eater', 'DSK', 'Duskmourn: House of Horror', '120', 'mythic', 'NM', 1, 1, 15.00, 'Collector booster foil', '2026-09-11 00:00:00', '2026-09-11 00:00:00'),
(7, 'Enduring Curiosity', 'DSK', 'Duskmourn: House of Horror', '50', 'rare', 'NM', 0, 1, 12.00, NULL, '2026-09-12 00:10:00', '2026-09-12 00:10:00'),
(7, 'Leyline of Resonance', 'DSK', 'Duskmourn: House of Horror', '144', 'rare', 'NM', 0, 2, 4.00, NULL, '2026-09-13 00:20:00', '2026-09-13 00:20:00'),
(7, 'Fear of Missing Out', 'DSK', 'Duskmourn: House of Horror', '131', 'rare', 'NM', 0, 1, 3.50, NULL, '2026-09-14 00:30:00', '2026-09-14 00:30:00'),
(8, 'Slickshot Show-Off', 'OTJ', 'Outlaws of Thunder Junction', '146', 'rare', 'NM', 0, 4, 3.00, NULL, '2026-09-14 20:50:00', '2026-09-14 20:50:00'),
(8, 'Oko, the Ringleader', 'OTJ', 'Outlaws of Thunder Junction', '223', 'mythic', 'NM', 0, 1, 6.00, NULL, '2026-09-15 21:00:00', '2026-09-15 21:00:00'),
(8, 'Kellan, the Kid', 'OTJ', 'Outlaws of Thunder Junction', '217', 'mythic', 'NM', 0, 1, 3.00, NULL, '2026-09-16 21:10:00', '2026-09-16 21:10:00'),
(8, 'Vraska, the Silencer', 'OTJ', 'Outlaws of Thunder Junction', '237', 'mythic', 'NM', 0, 1, 4.00, NULL, '2026-09-17 21:20:00', '2026-09-17 21:20:00'),
(8, 'Pest Control', 'OTJ', 'Outlaws of Thunder Junction', '95', 'uncommon', 'NM', 0, 4, 0.75, NULL, '2026-09-18 21:30:00', '2026-09-18 21:30:00'),
(9, 'Sheoldred, the Apocalypse', 'DMU', 'Dominaria United', '107', 'mythic', 'NM', 0, 1, 68.00, NULL, '2026-09-28 08:00:00', '2026-09-28 08:00:00'),
(9, 'Liliana of the Veil', 'DMU', 'Dominaria United', '97', 'mythic', 'NM', 0, 1, 14.00, NULL, '2026-09-29 08:10:00', '2026-09-29 08:10:00'),
(9, 'Leyline Binding', 'DMU', 'Dominaria United', '24', 'rare', 'NM', 0, 3, 5.00, NULL, '2026-09-23 08:20:00', '2026-09-23 08:20:00'),
(9, 'Shivan Devastator', 'DMU', 'Dominaria United', '143', 'mythic', 'LP', 0, 1, 3.00, NULL, '2026-09-24 08:30:00', '2026-09-24 08:30:00'),
(9, 'Karn, Living Legacy', 'DMU', 'Dominaria United', '1', 'mythic', 'NM', 0, 1, 4.00, NULL, '2026-09-25 08:40:00', '2026-09-25 08:40:00'),
(10, 'Mana Drain', '2X2', 'Double Masters 2022', '48', 'mythic', 'NM', 0, 1, 80.00, NULL, '2026-10-09 04:25:00', '2026-10-09 04:25:00'),
(10, 'Force of Negation', '2X2', 'Double Masters 2022', '47', 'mythic', 'NM', 0, 1, 40.00, NULL, '2026-10-10 04:35:00', '2026-10-10 04:35:00'),
(10, 'Cavern of Souls', '2X2', 'Double Masters 2022', '319', 'mythic', 'NM', 0, 1, 45.00, NULL, '2026-10-11 04:45:00', '2026-10-11 04:45:00'),
(10, 'Wrenn and Six', '2X2', 'Double Masters 2022', '253', 'mythic', 'NM', 0, 1, 42.00, NULL, '2026-10-12 04:55:00', '2026-10-12 04:55:00'),
(10, 'Aether Vial', '2X2', 'Double Masters 2022', '288', 'rare', 'NM', 0, 2, 10.00, NULL, '2026-10-06 05:05:00', '2026-10-06 05:05:00'),
(10, 'Monastery Mentor', '2X2', 'Double Masters 2022', '24', 'mythic', 'NM', 0, 1, 6.00, NULL, '2026-10-07 05:15:00', '2026-10-07 05:15:00'),
(11, 'Teferi, Time Raveler', 'WAR', 'War of the Spark', '221', 'rare', 'NM', 0, 2, 14.00, NULL, '2026-10-23 11:20:00', '2026-10-23 11:20:00'),
(11, 'Narset, Parter of Veils', 'WAR', 'War of the Spark', '61', 'uncommon', 'NM', 0, 4, 2.50, NULL, '2026-10-24 11:30:00', '2026-10-24 11:30:00'),
(11, 'Nicol Bolas, Dragon-God', 'WAR', 'War of the Spark', '207', 'mythic', 'LP', 0, 1, 5.00, 'Stamped prerelease promo', '2026-10-25 11:40:00', '2026-10-25 11:40:00'),
(12, 'The One Ring', 'LTR', 'The Lord of the Rings: Tales of Middle-earth', '246', 'mythic', 'NM', 1, 1, 150.00, 'Foil, sleeved and in a magnetic case', '2026-09-06 23:50:00', '2026-09-06 23:50:00'),
(12, 'Jeweled Lotus', 'CMM', 'Commander Masters', '396', 'mythic', 'NM', 1, 1, 120.00, 'Foil', '2026-09-08 00:00:00', '2026-09-08 00:00:00'),
(12, 'Underground Sea', '3ED', 'Revised Edition', '287', 'rare', 'NM', 0, 1, 750.00, 'Pack fresh', '2026-09-02 00:10:00', '2026-09-02 00:10:00'),
(12, 'Ocelot Pride', 'MH3', 'Modern Horizons 3', '38', 'mythic', 'NM', 1, 1, 90.00, 'Foil', '2026-09-03 00:20:00', '2026-09-03 00:20:00'),
(13, 'Leyline of the Guildpact', 'MKM', 'Murders at Karlov Manor', '217', 'rare', 'NM', 0, 2, 4.00, NULL, '2026-10-01 05:50:00', '2026-10-01 05:50:00'),
(13, 'Aurelia''s Vindicator', 'MKM', 'Murders at Karlov Manor', '5', 'mythic', 'NM', 0, 1, 3.00, NULL, '2026-10-02 06:00:00', '2026-10-02 06:00:00'),
(13, 'Kaya, Spirits'' Justice', 'MKM', 'Murders at Karlov Manor', '212', 'mythic', 'NM', 0, 1, 3.50, NULL, '2026-10-03 06:10:00', '2026-10-03 06:10:00'),
(13, 'Case of the Stashed Skeleton', 'MKM', 'Murders at Karlov Manor', '79', 'rare', 'NM', 0, 1, 2.00, NULL, '2026-10-04 06:20:00', '2026-10-04 06:20:00'),
(14, 'Llanowar Elves', 'FDN', 'Foundations', '219', 'common', 'NM', 0, 8, 0.50, NULL, '2026-11-09 02:10:00', '2026-11-09 02:10:00'),
(14, 'Shock', 'FDN', 'Foundations', '213', 'common', 'NM', 0, 8, 0.25, NULL, '2026-11-03 02:20:00', '2026-11-03 02:20:00'),
(14, 'Omniscience', 'FDN', 'Foundations', '157', 'mythic', 'NM', 0, 1, 6.00, 'The one mythic in the beginner box', '2026-11-04 02:30:00', '2026-11-04 02:30:00'),
(14, 'Day of Judgment', 'FDN', 'Foundations', '10', 'rare', 'NM', 0, 2, 1.50, NULL, '2026-11-05 02:40:00', '2026-11-05 02:40:00'),
(14, 'Giant Growth', 'FDN', 'Foundations', '218', 'common', 'NM', 0, 8, 0.15, NULL, '2026-11-06 02:50:00', '2026-11-06 02:50:00');
