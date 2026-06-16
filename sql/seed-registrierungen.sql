-- Beispiel-Registrierungen für Hallendienst (Testdaten)
-- Ausführen in phpMyAdmin oder: mysql -u root -p hallendienst < sql/seed-registrierungen.sql

USE hallendienst;

-- Optional: vorherige Demo-Daten entfernen
-- DELETE FROM checkin WHERE registeruid IN (SELECT uid FROM registriert WHERE qrcode LIKE 'qr-demo-%');
-- DELETE FROM registriert WHERE qrcode LIKE 'qr-demo-%';

INSERT INTO registriert (datum, funktion, vorname, name, gebdat, mtgl, strasse, plz, ort, tel, email, qrcode) VALUES
-- 8 Gäste
('2026-06-01', 'gast', 'LISA', 'HUBER', '1995-04-12', 'GAST', 'Hauptstraße', '2100', 'Langenlois', '06641234501', 'lisa.huber@example.com', 'qr-demo-001'),
('2026-06-02', 'gast', 'TOBIAS', 'WAGNER', '1988-09-23', 'GAST', 'Kirchenplatz', '2100', 'Langenlois', '06641234502', 'tobias.wagner@example.com', 'qr-demo-002'),
('2026-06-03', 'gast', 'SARAH', 'MAIER', '2001-01-07', 'GAST', 'Weinbergweg', '2100', 'Langenlois', '06641234503', 'sarah.maier@example.com', 'qr-demo-003'),
('2026-06-04', 'gast', 'FELIX', 'PICHLER', '1992-11-30', 'GAST', 'Gartenstraße', '2100', 'Langenlois', '06641234504', 'felix.pichler@example.com', 'qr-demo-004'),
('2026-06-05', 'gast', 'JULIA', 'KOGLER', '1999-06-18', 'GAST', 'Schulgasse', '2100', 'Langenlois', '06641234505', 'julia.kogler@example.com', 'qr-demo-005'),
('2026-06-06', 'gast', 'DAVID', 'LEITNER', '1985-03-25', 'GAST', 'Bahnstraße', '2100', 'Langenlois', '06641234506', 'david.leitner@example.com', 'qr-demo-006'),
('2026-06-07', 'gast', 'ANNA', 'BRUNNER', '2003-08-14', 'GAST', 'Feldgasse', '2100', 'Langenlois', '06641234507', 'anna.brunner@example.com', 'qr-demo-007'),
('2026-06-08', 'gast', 'MARKUS', 'STEINER', '1990-12-02', 'GAST', 'Ringstraße', '2100', 'Langenlois', '06641234508', 'markus.steiner@example.com', 'qr-demo-008'),

-- 12 Mitglieder (fiktive Mitgliedsnummern)
('2026-05-10', 'mitglied', 'MICHAEL', 'GRUBER', '1987-02-15', '10001', '', '', '', '06641234601', 'michael.gruber@example.com', 'qr-demo-009'),
('2026-05-11', 'mitglied', 'CHRISTINA', 'BAUER', '1993-07-22', '10002', '', '', '', '06641234602', 'christina.bauer@example.com', 'qr-demo-010'),
('2026-05-12', 'mitglied', 'ANDREAS', 'FISCHER', '1979-11-08', '10003', '', '', '', '06641234603', 'andreas.fischer@example.com', 'qr-demo-011'),
('2026-05-13', 'mitglied', 'PETRA', 'WOLF', '1996-05-19', '10004', '', '', '', '06641234604', 'petra.wolf@example.com', 'qr-demo-012'),
('2026-05-14', 'mitglied', 'STEFAN', 'LANG', '1984-10-03', '10005', '', '', '', '06641234605', 'stefan.lang@example.com', 'qr-demo-013'),
('2026-05-15', 'mitglied', 'NINA', 'EGGER', '2000-01-27', '10006', '', '', '', '06641234606', 'nina.egger@example.com', 'qr-demo-014'),
('2026-05-16', 'mitglied', 'THOMAS', 'MOSER', '1975-09-11', '10007', '', '', '', '06641234607', 'thomas.moser@example.com', 'qr-demo-015'),
('2026-05-17', 'mitglied', 'KATHARINA', 'HOFER', '1991-04-06', '10008', '', '', '', '06641234608', 'katharina.hofer@example.com', 'qr-demo-016'),
('2026-05-18', 'mitglied', 'MARTIN', 'LEITGEB', '1989-12-21', '10009', '', '', '', '06641234609', 'martin.leitgeb@example.com', 'qr-demo-017'),
('2026-05-19', 'mitglied', 'SANDRA', 'REITER', '1994-08-09', '10010', '', '', '', '06641234610', 'sandra.reiter@example.com', 'qr-demo-018'),
('2026-05-20', 'mitglied', 'FLORIAN', 'EBNER', '1982-06-16', '10011', '', '', '', '06641234611', 'florian.ebner@example.com', 'qr-demo-019'),
('2026-05-21', 'mitglied', 'EVA', 'SCHMID', '1998-03-04', '10012', '', '', '', '06641234612', 'eva.schmid@example.com', 'qr-demo-020');

-- Passende Mitgliederstammdaten (für Check-in-Logik der Mitglieder)
INSERT INTO mitglieder (mtgl, name, vorname, gebdat, alt, aktiv, bezahlt) VALUES
('10001', 'GRUBER', 'MICHAEL', '1987-02-15', 39, 'aktiv', '0'),
('10002', 'BAUER', 'CHRISTINA', '1993-07-22', 32, 'aktiv', '0'),
('10003', 'FISCHER', 'ANDREAS', '1979-11-08', 46, 'aktiv', '0'),
('10004', 'WOLF', 'PETRA', '1996-05-19', 30, 'aktiv', '25.00'),
('10005', 'LANG', 'STEFAN', '1984-10-03', 41, 'aktiv', '0'),
('10006', 'EGGER', 'NINA', '2000-01-27', 26, 'aktiv', '0'),
('10007', 'MOSER', 'THOMAS', '1975-09-11', 50, 'inaktiv', '0'),
('10008', 'HOFER', 'KATHARINA', '1991-04-06', 35, 'aktiv', '0'),
('10009', 'LEITGEB', 'MARTIN', '1989-12-21', 36, 'aktiv', '0'),
('10010', 'REITER', 'SANDRA', '1994-08-09', 31, 'aktiv', '0'),
('10011', 'EBNER', 'FLORIAN', '1982-06-16', 43, 'aktiv', '0'),
('10012', 'SCHMID', 'EVA', '1998-03-04', 28, 'aktiv', '0')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  vorname = VALUES(vorname),
  gebdat = VALUES(gebdat),
  alt = VALUES(alt),
  aktiv = VALUES(aktiv),
  bezahlt = VALUES(bezahlt);

-- Optional: 5 Personen heute eingecheckt (für dienst.php Standardansicht)
INSERT INTO checkin (registeruid, mtgl, checkin, checkout)
SELECT r.uid, r.mtgl, NOW(), NULL
FROM registriert r
WHERE r.qrcode IN ('qr-demo-001', 'qr-demo-009', 'qr-demo-010', 'qr-demo-012', 'qr-demo-015')
  AND NOT EXISTS (
    SELECT 1 FROM checkin c
    WHERE c.registeruid = r.uid
      AND c.checkout IS NULL
      AND c.checkin >= CURDATE()
  );
