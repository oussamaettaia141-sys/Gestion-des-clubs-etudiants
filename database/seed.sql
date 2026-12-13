USE club_ensaj;
INSERT INTO users (role, full_name, email, password_hash, account_status, email_verified_at)
VALUES ('admin', 'Administration AEI', 'admin@ucd.ac.ma', '$2y$12$wL/.bTtm.XHuZ2ax8/u1DOsPSD0swjp9u1PJ72QSr2D/h29WLnSUG', 'active', NOW());

-- Demo clubs (images are provided in public/assets/img/clubs/).
INSERT INTO users (role, full_name, email, password_hash, account_status, email_verified_at) VALUES
('club', 'Club Robotique ENSAJ', 'robotique@ucd.ac.ma', '$2y$12$wL/.bTtm.XHuZ2ax8/u1DOsPSD0swjp9u1PJ72QSr2D/h29WLnSUG', 'active', NOW()),
('club', 'Enactus ENSAJ', 'enactus@ucd.ac.ma', '$2y$12$wL/.bTtm.XHuZ2ax8/u1DOsPSD0swjp9u1PJ72QSr2D/h29WLnSUG', 'active', NOW()),
('club', 'Hackademy ENSAJ', 'hackademy@ucd.ac.ma', '$2y$12$wL/.bTtm.XHuZ2ax8/u1DOsPSD0swjp9u1PJ72QSr2D/h29WLnSUG', 'active', NOW()),
('club', 'Civil Engineering Club', 'civil@ucd.ac.ma', '$2y$12$wL/.bTtm.XHuZ2ax8/u1DOsPSD0swjp9u1PJ72QSr2D/h29WLnSUG', 'active', NOW()),
('club', 'SHIP Club ENSAJ', 'ship@ucd.ac.ma', '$2y$12$wL/.bTtm.XHuZ2ax8/u1DOsPSD0swjp9u1PJ72QSr2D/h29WLnSUG', 'active', NOW());

INSERT INTO clubs (account_user_id, name, slug, category, faculty, founding_year, description, objectives, logo_path, contact_email, status)
SELECT id, 'Club Robotique ENSAJ', 'club-robotique-ensaj', 'Technologie & IA', 'Génie Informatique', 2016, 'Le Club Robotique rassemble les passionnés de robotique, électronique, systèmes embarqués et intelligence artificielle.', 'Organiser des ateliers, compétitions et projets pratiques autour des technologies.', 'assets/img/clubs/indensaj.jpg', 'robotique@ucd.ac.ma', 'active' FROM users WHERE email='robotique@ucd.ac.ma';
INSERT INTO clubs (account_user_id, name, slug, category, faculty, founding_year, description, objectives, logo_path, contact_email, status)
SELECT id, 'Enactus ENSAJ', 'enactus-ensaj', 'Entrepreneuriat', 'Génie Industriel', 2018, 'Une communauté étudiante qui développe des projets entrepreneuriaux à impact.', 'Transformer les idées en projets durables et utiles à la communauté.', 'assets/img/clubs/enactus.jpg', 'enactus@ucd.ac.ma', 'active' FROM users WHERE email='enactus@ucd.ac.ma';
INSERT INTO clubs (account_user_id, name, slug, category, faculty, founding_year, description, objectives, logo_path, contact_email, status)
SELECT id, 'Hackademy ENSAJ', 'hackademy-ensaj', 'Technologie & IA', 'Génie Informatique', 2021, 'Communauté dédiée au développement logiciel, à la cybersécurité et au partage des connaissances.', 'Former les étudiants par des ateliers et challenges techniques.', 'assets/img/clubs/hackademy.jpg', 'hackademy@ucd.ac.ma', 'active' FROM users WHERE email='hackademy@ucd.ac.ma';
INSERT INTO clubs (account_user_id, name, slug, category, faculty, founding_year, description, objectives, logo_path, contact_email, status)
SELECT id, 'Civil Engineering Club', 'civil-engineering-club', 'Autre', 'Génie Civil', 2020, 'Club des étudiants intéressés par le génie civil, la construction et les infrastructures.', 'Promouvoir l’innovation et la pratique dans les métiers du génie civil.', 'assets/img/clubs/civil.jpg', 'civil@ucd.ac.ma', 'active' FROM users WHERE email='civil@ucd.ac.ma';
INSERT INTO clubs (account_user_id, name, slug, category, faculty, founding_year, description, objectives, logo_path, contact_email, status)
SELECT id, 'SHIP Club ENSAJ', 'ship-club-ensaj', 'Culture & Arts', NULL, 2022, 'Club étudiant favorisant les activités et initiatives de la communauté ENSAJ.', 'Créer des espaces de partage, de créativité et de collaboration.', 'assets/img/clubs/ship.jpg', 'ship@ucd.ac.ma', 'active' FROM users WHERE email='ship@ucd.ac.ma';

INSERT INTO club_poles (club_id,name,description,display_order)
SELECT id, 'Systèmes embarqués & IoT', 'Conception de systèmes embarqués, capteurs et objets connectés.', 0 FROM clubs WHERE slug='club-robotique-ensaj';
INSERT INTO club_poles (club_id,name,description,display_order)
SELECT id, 'IA & Vision', 'Projets de vision par ordinateur et intelligence artificielle.', 1 FROM clubs WHERE slug='club-robotique-ensaj';
INSERT INTO club_poles (club_id,name,description,display_order)
SELECT id, 'Drones & Compétitions', 'Prototypage, pilotage et préparation aux compétitions robotiques.', 2 FROM clubs WHERE slug='club-robotique-ensaj';

INSERT INTO events (club_id, created_by, title, category, description, event_date, start_time, end_time, location, capacity, audience, certificate_enabled, status, submitted_at)
SELECT c.id, c.account_user_id, 'Atelier Arduino & IoT', 'Atelier technique', 'Initiation pratique aux microcontrôleurs ESP32, lecture de capteurs et pilotage en temps réel.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00:00', '13:00:00', 'Laboratoire électronique — ENSAJ', 35, 'all_students', 1, 'accepted', NOW() FROM clubs c WHERE c.slug='club-robotique-ensaj';
INSERT INTO events (club_id, created_by, title, category, description, event_date, start_time, end_time, location, capacity, audience, status, submitted_at)
SELECT c.id, c.account_user_id, 'Hackathon ENSAJ', 'Compétition / Hackathon', 'Un challenge collaboratif pour imaginer et développer des solutions numériques.', DATE_ADD(CURDATE(), INTERVAL 18 DAY), '09:00:00', '18:00:00', 'Amphithéâtre ENSAJ', 80, 'all_students', 'pending', NOW() FROM clubs c WHERE c.slug='hackademy-ensaj';

-- Démo uniquement : un compte étudiant est précréé et actif.
INSERT INTO users (role, full_name, email, password_hash, student_code, faculty, study_year, account_status, email_verified_at)
VALUES ('student', 'Oussama Ettaia', 'oussama@ucd.ac.ma', '$2y$12$wL/.bTtm.XHuZ2ax8/u1DOsPSD0swjp9u1PJ72QSr2D/h29WLnSUG', 'UCD-DEMO-001', 'GI', '2ème année', 'active', NOW());

INSERT INTO memberships (student_id, club_id, desired_pole, motivation, status, reviewed_at)
SELECT u.id, c.id, 'Systèmes embarqués', 'Je souhaite participer aux projets robotique et IoT.', 'accepted', NOW() FROM users u JOIN clubs c ON c.slug='club-robotique-ensaj' WHERE u.email='oussama@ucd.ac.ma';
