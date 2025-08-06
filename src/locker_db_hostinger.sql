-- Script adaptado a tu base de datos real para Hostinger
-- Incluye todas las tablas y campos según tus capturas

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    clave VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS profesores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    clave VARCHAR(20) NOT NULL,
    tarjeta_uid VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS lockers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL,
    descripcion VARCHAR(100) NOT NULL,
    disponible TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS accesos_admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    fecha_login DATETIME,
    FOREIGN KEY (admin_id) REFERENCES profesores(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS accesos_usuario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    fecha_login DATETIME,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS accesos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    profesor_id INT NOT NULL,
    locker_id INT NOT NULL,
    fecha_hora DATETIME,
    metodo ENUM('rfid','clave') NOT NULL,
    tipo ENUM('retiro','devolucion') NOT NULL,
    FOREIGN KEY (profesor_id) REFERENCES profesores(id) ON DELETE CASCADE,
    FOREIGN KEY (locker_id) REFERENCES lockers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS estado_llaves (
    id_locker INT NOT NULL,
    disponible TINYINT(1) NOT NULL,
    fecha DATETIME,
    PRIMARY KEY (id_locker, fecha),
    FOREIGN KEY (id_locker) REFERENCES lockers(id) ON DELETE CASCADE
);

-- Ejemplo de inserción de profesores
INSERT INTO profesores (nombre, clave, tarjeta_uid) VALUES
('Jorge Rosales', '123A', 'FAC2313B'),
('Pedro Said', '1545', 'C43213B8'),
('Michel Margarita Dolores', '1658', '2096BE20'),
('Alberto Bravo', '875B', 'F31B1E1D');

-- Ejemplo de inserción de lockers
INSERT INTO lockers (numero, descripcion, disponible) VALUES
(1, 'Salon C1', 1),
(2, 'Salon C2', 1),
(3, 'Lenguage Lab', 1),
(4, 'Laboratorio 1', 0);

-- Ejemplo de inserción de usuarios
INSERT INTO usuarios (nombre, correo, clave) VALUES
('Usuario Ejemplo', 'usuario@utd.mx', '$2y$10$EjemploHashUsuario');

-- Ejemplo de inserción de accesos_admin
INSERT INTO accesos_admin (admin_id, fecha_login) VALUES
(1, NOW()), (2, NOW());

-- Ejemplo de inserción de accesos_usuario
INSERT INTO accesos_usuario (usuario_id, fecha_login) VALUES
(1, NOW());

-- Ejemplo de inserción de accesos
INSERT INTO accesos (profesor_id, locker_id, fecha_hora, metodo, tipo) VALUES
(1, 2, '2025-06-10 18:41:06', 'rfid', 'retiro'),
(2, 2, '2025-06-10 18:45:32', 'clave', 'retiro');

-- Ejemplo de inserción de estado_llaves
INSERT INTO estado_llaves (id_locker, disponible, fecha) VALUES
(1, 0, '2025-07-31 22:40:33'),
(2, 0, '2025-07-31 22:40:34'),
(3, 0, '2025-07-31 22:40:00'),
(4, 0, '2025-07-31 22:40:01');

-- Este script está listo para importar en Hostinger y funcionar con tu sistema actual.
