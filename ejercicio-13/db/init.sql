CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL
);

INSERT INTO productos (nombre, precio) VALUES
('Teclado mecánico ANSI', 79.95),
('Ratón ergonómico', 45.50),
('Monitor 27 pulgadas', 219.00);
