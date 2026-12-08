-- Données de test pour les clients
DELETE FROM customers;

INSERT INTO customers (name, email, phone, address, city) VALUES
('Rakoto Jean',       'rakoto.jean@example.mg',     '034 12 345 67', 'Lot II B 12 Antanimena',   'Antananarivo'),
('Rasoa Marie',       'rasoa.marie@example.mg',     '033 45 678 90', 'Lot III C 4 Ambohipo',     'Antananarivo'),
('Andry Rabe',        'andry.rabe@example.mg',      '032 11 223 34', 'Rue des Roses, Analakely', 'Antananarivo'),
('Soa Randria',       'soa.randria@example.mg',     '034 98 765 43', 'Avenue de l''Indépendance','Fianarantsoa'),
('Hery Rakotomalala', 'hery.rakoto@example.mg',     '033 00 111 22', 'Boulevard Nord',           'Mahajanga'),
('Naina Rasoanaivo',  'naina.rasoanaivo@example.mg','032 55 667 88', 'Lot 45 Bis Tsaralalàna',   'Antananarivo'),
('Fara Andrianina',   'fara.andrianina@example.mg', '034 77 889 99', 'Route de l''Université',   'Antsirabe'),
('Tiana Ravelo',      'tiana.ravelo@example.mg',    '033 22 334 44', 'Cité Ampefiloha, Bât. C',  'Antananarivo');