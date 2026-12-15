-- Base de données utilisée par les tests (PHPUnit).
-- Ce fichier est joué une seule fois, au premier démarrage de MySQL.
CREATE DATABASE IF NOT EXISTS espace_o_test;
GRANT ALL PRIVILEGES ON espace_o_test.* TO 'espace_o'@'%';
