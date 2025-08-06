-- Tabla para eventos/agendas de salones
CREATE TABLE IF NOT EXISTS agenda_salones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    salon_id INT NOT NULL,
    titulo VARCHAR(100) NOT NULL,
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME NOT NULL,
    descripcion TEXT,
    FOREIGN KEY (salon_id) REFERENCES salones(id) ON DELETE CASCADE
);
