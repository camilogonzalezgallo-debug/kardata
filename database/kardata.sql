
CREATE DATABASE kardata;
USE kardata;

CREATE TABLE usuarios(
 id INT AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(100),
 correo VARCHAR(100),
 password VARCHAR(255),
 rol ENUM('estudiante','tutor','admin')
);
