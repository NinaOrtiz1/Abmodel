<?php
session_start();
require_once __DIR__ . '/../src/Database.php';

// Lógica para login de admin y registro de usuario normal
$error = '';
$success = '';
$showRegister = isset($_POST['showRegister']) || isset($_POST['registrar_usuario']);
$pdo = Database::getInstance()->getConnection();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $usuario = $_POST['usuario'] ?? '';
        $clave = $_POST['clave'] ?? '';
        // Buscar en profesores (admin) por nombre
        $stmt = $pdo->prepare('SELECT * FROM profesores WHERE nombre = ?');
        $stmt->execute([$usuario]);
        $admin = $stmt->fetch();
        if ($admin && $admin['clave'] === $clave) {
            $_SESSION['admin'] = $admin['id'];
            $pdo->prepare('INSERT INTO accesos_admin (admin_id, fecha_login) VALUES (?, NOW())')->execute([$admin['id']]);
            header('Location: dashboard.php');
            exit;
        }
        // Si no es admin, buscar en usuarios (login por correo)
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE correo = ?');
        $stmt->execute([$usuario]);
        $usuarioRow = $stmt->fetch();
        if ($usuarioRow && password_verify($clave, $usuarioRow['clave'])) {
            $_SESSION['usuario'] = $usuarioRow['id'];
            // Registrar acceso usuario
            $pdo->prepare('INSERT INTO accesos_usuario (usuario_id) VALUES (?)')->execute([$usuarioRow['id']]);
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Usuario o clave incorrectos';
    } elseif (isset($_POST['registrar_usuario'])) {
        $nombre = $_POST['nombre'] ?? '';
        $correo = $_POST['correo'] ?? '';
        $clave = $_POST['clave'] ?? '';
        if ($nombre && $correo && $clave) {
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, correo, clave) VALUES (?, ?, ?)');
            try {
                $stmt->execute([$nombre, $correo, $hash]);
                $success = 'Usuario registrado correctamente. Ahora puedes iniciar sesión.';
                $showRegister = false;
            } catch (PDOException $e) {
                $error = 'Error: El correo ya está registrado.';
                $showRegister = true;
            }
        } else {
            $error = 'Todos los campos son obligatorios';
            $showRegister = true;
        }
    }
}
include __DIR__ . '/../templates/login.html';
