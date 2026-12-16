CREATE DATABASE IF NOT EXISTS buenmood_ev03 CHARACTER SET utf8mb4;
USE buenmood_ev03;
CREATE TABLE IF NOT EXISTS producto (
 idProducto INT AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(100) NOT NULL,
 descripcion VARCHAR(200) NOT NULL,
 precio INT NOT NULL CHECK (precio > 0),
 stock INT NOT NULL CHECK (stock >= 0)
) ENGINE=InnoDB;
INSERT INTO producto (nombre, descripcion, precio, stock)
SELECT 'Camiseta clásica', 'Algodón, talla M', 55000, 12
WHERE NOT EXISTS (SELECT 1 FROM producto);
