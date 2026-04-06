<?php
session_start();

require_once __DIR__ . '/../Base_Datos/database.php';
require_once __DIR__ . '/../Models/usuario.php';

class UsuarioController {

    public function registrar() {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../Views/usuario/Registre.php");
            exit;
        }

        $nombres = trim($_POST['nombres'] ?? '');
        $apellidos = trim($_POST['apellidos'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirmar_password = trim($_POST['confirm_password'] ?? '');
        $rol = trim($_POST['rol'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');

        if (empty($nombres) || empty($apellidos) || empty($email) || empty($password) || empty($confirmar_password)) {
            $_SESSION['alert'] = [
                'icon' => 'warning',
                'title' => 'Campos incompletos',
                'text' => 'Debe completar todos los campos'
            ];
            header("Location: ../Views/usuario/Registre.php");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['alert'] = [
                'icon' => 'error',
                'title' => 'Correo inválido',
                'text' => 'Ingrese un correo válido'
            ];
            header("Location: ../Views/usuario/Registre.php");
            exit;
        }

        if ($password !== $confirmar_password) {
            $_SESSION['alert'] = [
                'icon' => 'error',
                'title' => 'Error',
                'text' => 'Las contraseñas no coinciden'
            ];
            header("Location: ../Views/usuario/Registre.php");
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['alert'] = [
                'icon' => 'warning',
                'title' => 'Contraseña inválida',
                'text' => 'La contraseña debe tener al menos 6 caracteres'
            ];
            header("Location: ../Views/usuario/Registre.php");
            exit;
        }

        if ($rol === 'acudiente' && empty($telefono)) {
            $_SESSION['alert'] = [
                'icon' => 'warning',
                'title' => 'Teléfono requerido',
                'text' => 'Debe ingresar el teléfono'
            ];
            header("Location: ../Views/usuario/Registre.php");
            exit;
        }

        $database = new database();
        $db = $database->conectar();

        $usuario = new Usuario($db);

        if ($usuario->existeCorreo($email)) {
            $_SESSION['alert'] = [
                'icon' => 'error',
                'title' => 'Correo existente',
                'text' => 'Este correo ya está registrado'
            ];
            header("Location: ../Views/usuario/Registre.php");
            exit;
        }

        $datos = [
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'rol' => $rol,
            'telefono' => $telefono
        ];

        $resultado = $usuario->registrar($datos);

        if ($resultado === true) {
            $_SESSION['alert'] = [
                'icon' => 'success',
                'title' => 'Registro exitoso',
                'text' => 'Tu cuenta fue creada correctamente',
                'redirect' => 'Login.php'
            ];

            header("Location: ../Views/usuario/Registre.php");
            exit;

        } else {
            $_SESSION['alert'] = [
                'icon' => 'error',
                'title' => 'Error',
                'text' => $resultado
            ];

            header("Location: ../Views/usuario/Registre.php");
            exit;
        }
    }

    public function login() {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../Views/usuario/Login.php");
            exit;
        }

        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($email) || empty($password)) {
            $_SESSION['alert'] = [
                'icon' => 'warning',
                'title' => 'Campos incompletos',
                'text' => 'Debe ingresar correo y contraseña'
            ];
            header("Location: ../Views/usuario/Login.php");
            exit;
        }

        $database = new database();
        $db = $database->conectar();

        $usuario = new Usuario($db);
        $datosUsuario = $usuario->obtenerPorEmail($email);

        if (!$datosUsuario) {
            $_SESSION['alert'] = [
                'icon' => 'error',
                'title' => 'Error de acceso',
                'text' => 'Correo o contraseña incorrectos'
            ];
            header("Location: ../Views/usuario/Login.php");
            exit;
        }

        if (!password_verify($password, $datosUsuario['password_hash'])) {
            $_SESSION['alert'] = [
                'icon' => 'error',
                'title' => 'Error de acceso',
                'text' => 'Correo o contraseña incorrectos'
            ];
            header("Location: ../Views/usuario/Login.php");
            exit;
        }

        $_SESSION['usuario_id'] = $datosUsuario['id_usuario'];
        $_SESSION['usuario_nombre'] = $datosUsuario['nombres'] . ' ' . $datosUsuario['apellidos'];
        $_SESSION['usuario_email'] = $datosUsuario['email'];
        $_SESSION['usuario_rol'] = $datosUsuario['rol'];

        header("Location: ../Views/usuario/dashboard.php");
        exit;
    }

    public function logout() {
        session_destroy();
        header("Location: ../Views/usuario/Login.php");
        exit;
    }
}

$action = $_GET['action'] ?? 'registrar';

$controller = new UsuarioController();

switch ($action) {
    case 'login':
        $controller->login();
        break;
    case 'logout':
        $controller->logout();
        break;
    case 'registrar':
    default:
        $controller->registrar();
        break;
}
?>