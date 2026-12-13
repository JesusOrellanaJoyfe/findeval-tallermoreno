-- setup.sql — base de datos Taller Moreno (MariaDB de XAMPP)
CREATE DATABASE IF NOT EXISTS tallermoreno CHARACTER SET utf8mb4;

USE tallermoreno;

CREATE TABLE IF NOT EXISTS personal (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(64) NOT NULL
);

CREATE TABLE IF NOT EXISTS clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL
);

CREATE TABLE IF NOT EXISTS citas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  cliente_id INT NOT NULL,
  matricula VARCHAR(15) NOT NULL,
  tipo VARCHAR(20) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  observaciones TEXT
);

-- Contraseñas con bcrypt (password_hash). jefe@tallermoreno.es -> 123456 ; mecanico@ -> taller2026
INSERT INTO personal (nombre, email, password) VALUES
  ('Antonio Moreno', 'jefe@tallermoreno.es', '$2y$10$oEabs5D9w7rTiX5SPitp7OSbzsQYyH7sWJRcku7UUUhPMyOZgxvv2'),
  ('Sonia Gil', 'mecanico@tallermoreno.es', '$2y$10$q2vAXbS4y2icxBQQW6biSeAzkd6LBpYuIyDROPstj9iFRLly/pxOi');

INSERT INTO clientes (nombre, email) VALUES
  ('Marta Pinto', 'marta@demo.es'),
  ('Luis Arroyo', 'luis@demo.es'),
  ('Nerea Gil', 'nerea@demo.es');

INSERT INTO citas (fecha, cliente_id, matricula, tipo, estado, observaciones) VALUES
  ('2026-12-01', 1, '1234ABC', 'frenos', 'pendiente', 'Ruido al frenar. Revisar pastillas traseras.'),
  ('2026-12-03', 2, '5678DEF', 'revision', 'pendiente', 'Viene para la revision de los 60.000 km.'),
  ('2026-12-04', 3, '9012GHI', 'emision', 'listo', 'Aprobado a la primera.');
