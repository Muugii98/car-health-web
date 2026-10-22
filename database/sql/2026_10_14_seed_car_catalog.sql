-- Машины каталогийн жишээ өгөгдөл (SeedCarCatalog migration-ы SQL хувилбар). Давтан ажиллуулахад давхардахгүй.
-- Хэрэв `php artisan migrate`-аар ажиллуулах бол энийг ажиллуулж БОЛОХГҮЙ.

INSERT IGNORE INTO car_makes (name) VALUES ('Toyota');
INSERT IGNORE INTO car_makes (name) VALUES ('Honda');
INSERT IGNORE INTO car_makes (name) VALUES ('Hyundai');
INSERT IGNORE INTO car_makes (name) VALUES ('Nissan');
INSERT IGNORE INTO car_makes (name) VALUES ('Lexus');
INSERT IGNORE INTO car_makes (name) VALUES ('Subaru');
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Prius' FROM car_makes WHERE name = 'Toyota';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Land Cruiser' FROM car_makes WHERE name = 'Toyota';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Corolla' FROM car_makes WHERE name = 'Toyota';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Aqua' FROM car_makes WHERE name = 'Toyota';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Fit' FROM car_makes WHERE name = 'Honda';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'CR-V' FROM car_makes WHERE name = 'Honda';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Sonata' FROM car_makes WHERE name = 'Hyundai';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Tucson' FROM car_makes WHERE name = 'Hyundai';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'X-Trail' FROM car_makes WHERE name = 'Nissan';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Note' FROM car_makes WHERE name = 'Nissan';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'RX' FROM car_makes WHERE name = 'Lexus';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Forester' FROM car_makes WHERE name = 'Subaru';
INSERT IGNORE INTO car_models (make_id, name) SELECT id, 'Impreza' FROM car_makes WHERE name = 'Subaru';

INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Prius 20', 'NHW20', 2003, 2009, '1NZ-FXE', 'Гибрид' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Prius'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Prius 20');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Prius 30', 'ZVW30', 2009, 2015, '2ZR-FXE', 'Гибрид' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Prius'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Prius 30');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Prius α', 'ZVW40 / ZVW41', 2011, 2021, '2ZR-FXE', 'Гибрид' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Prius'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Prius α');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Prius 50', 'ZVW50', 2015, 2022, '2ZR-FXE', 'Гибрид' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Prius'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Prius 50');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Land Cruiser 100', 'UZJ100', 1998, 2007, '2UZ-FE', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Land Cruiser'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Land Cruiser 100');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Land Cruiser 200', 'URJ202', 2007, 2021, '1UR-FE', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Land Cruiser'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Land Cruiser 200');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Corolla E140', 'ZRE142', 2006, 2013, '1ZR-FE', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Corolla'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Corolla E140');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Corolla E170', 'ZRE172', 2013, 2019, '2ZR-FAE', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Corolla'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Corolla E170');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Aqua NHP10', 'NHP10', 2011, 2021, '1NZ-FXE', 'Гибрид' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Toyota' AND m.name = 'Aqua'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Aqua NHP10');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Fit GE', 'GE6 / GE8', 2007, 2013, 'L13A', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Honda' AND m.name = 'Fit'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Fit GE');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Fit GK', 'GK3 / GK5', 2013, 2020, 'L13B', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Honda' AND m.name = 'Fit'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Fit GK');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'CR-V RE', 'RE3 / RE4', 2006, 2012, 'K24A', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Honda' AND m.name = 'CR-V'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'CR-V RE');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'CR-V RM', 'RM1 / RM4', 2011, 2016, 'R20A', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Honda' AND m.name = 'CR-V'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'CR-V RM');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Sonata YF', 'YF', 2009, 2014, 'G4KD', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Hyundai' AND m.name = 'Sonata'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Sonata YF');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Sonata LF', 'LF', 2014, 2019, 'G4NA', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Hyundai' AND m.name = 'Sonata'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Sonata LF');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Tucson TL', 'TL', 2015, 2020, 'G4FJ', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Hyundai' AND m.name = 'Tucson'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Tucson TL');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'X-Trail T31', 'T31', 2007, 2013, 'MR20DE', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Nissan' AND m.name = 'X-Trail'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'X-Trail T31');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'X-Trail T32', 'T32', 2013, 2021, 'MR20DD', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Nissan' AND m.name = 'X-Trail'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'X-Trail T32');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Note E12', 'E12', 2012, 2020, 'HR12DE', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Nissan' AND m.name = 'Note'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Note E12');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'RX 350 AL10', 'GGL15 / GGL10', 2009, 2015, '2GR-FE', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Lexus' AND m.name = 'RX'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'RX 350 AL10');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'RX 350 AL20', 'GGL25', 2015, 2022, '2GR-FKS', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Lexus' AND m.name = 'RX'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'RX 350 AL20');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Forester SH', 'SH5', 2007, 2012, 'EJ20', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Subaru' AND m.name = 'Forester'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Forester SH');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Forester SJ', 'SJ5', 2012, 2018, 'FB20', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Subaru' AND m.name = 'Forester'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Forester SJ');
INSERT INTO car_generations (model_id, name, frames, year_start, year_end, engine, fuel_type)
  SELECT m.id, 'Impreza GP', 'GP7', 2011, 2016, 'FB20', 'Бензин' FROM car_models m JOIN car_makes k ON k.id = m.make_id
  WHERE k.name = 'Subaru' AND m.name = 'Impreza'
  AND NOT EXISTS (SELECT 1 FROM car_generations g WHERE g.model_id = m.id AND g.name = 'Impreza GP');
