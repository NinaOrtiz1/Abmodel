<?php
// Funciones para usuarios CRUD y hash de contraseñas
require_once __DIR__ . '/Database.php';
class Usuario {
    public static function crear($nombre, $correo, $clave) {
        $pdo = Database::getInstance()->getConnection();
        $hash = password_hash($clave, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, correo, clave) VALUES (?, ?, ?)');
        return $stmt->execute([$nombre, $correo, $hash]);
    }
    public static function obtenerTodos() {
        $pdo = Database::getInstance()->getConnection();
        return $pdo->query('SELECT * FROM usuarios')->fetchAll();
    }
    public static function obtenerPorId($id) {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public static function actualizar($id, $nombre, $correo, $clave = null) {
        $pdo = Database::getInstance()->getConnection();
        if ($clave) {
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE usuarios SET nombre=?, correo=?, clave=? WHERE id=?');
            return $stmt->execute([$nombre, $correo, $hash, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE usuarios SET nombre=?, correo=? WHERE id=?');
            return $stmt->execute([$nombre, $correo, $id]);
        }
    }
    public static function eliminar($id) {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id=?');
        return $stmt->execute([$id]);
    }
    public static function autenticar($correo, $clave) {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE correo = ?');
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch();
        if ($usuario && password_verify($clave, $usuario['clave'])) {
            return $usuario;
        }
        return false;
    }
}
