-- Fictional athletes and results for the local demo.
INSERT INTO country (country_id, name, code) VALUES (1, 'Slovensko', 'SVK'), (2, 'Francúzsko', 'FRA');
INSERT INTO city (city_id, name, country_id) VALUES (1, 'Bratislava', 1), (2, 'Paríž', 2);
INSERT INTO discipline (discipline_id, name) VALUES (1, 'Atletika – 100 m'), (2, 'Plávanie – 200 m');
INSERT INTO olympic_games (oh_id, year, oh_order, type, city_id) VALUES (1, 2024, 33, 'LOH', 2);
INSERT INTO person (person_id, first_name, last_name, birth_day, birth_city_id) VALUES
    (1, 'Demo', 'Bežec', '1999-05-06', 1), (2, 'Demo', 'Plavkyňa', '2000-09-11', 1);
INSERT INTO result (placement, person_id, olympics_id, discipline_id) VALUES (1, 1, 1, 1), (3, 2, 1, 2);
