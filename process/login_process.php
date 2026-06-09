<?php

session_start();

include '../config/koneksi.php';

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';


// CEK EMAIL

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);


// JIKA EMAIL DITEMUKAN

if($user){

    // CEK STATUS AKUN

    if($user['status'] != 'active'){

        header("Location: ../login.php?pending=1");
        exit;
    }


    // CEK PASSWORD

    if(password_verify($password, $user['password']) || $password == $user['password']){


        // SESSION USER

        $_SESSION['user'] = [

            'id'     => $user['id'],
            'name'   => $user['name'],
            'email'  => $user['email'],
            'role'   => $user['role'],
            'nim'    => $user['nim'],
            'major'  => $user['major'],
            'avatar' => $user['avatar'] ?? null,
            'status' => $user['status'] ?? 'active'

        ];


        // REDIRECT ROLE

        if($user['role'] == 'student'){

            header("Location: ../mahasiswa/dashboard_mahasiswa.php");
            exit;

        } elseif($user['role'] == 'lecturer'){

            header("Location: ../dosen/dashboard_dosen.php");
            exit;

        } elseif($user['role'] == 'admin'){

            header("Location: ../admin/dashboard_admin.php");
            exit;
        }

    } else {

        // PASSWORD SALAH

        header("Location: ../login.php?error=password");
        exit;
    }

} else {

    // EMAIL TIDAK DITEMUKAN

    header("Location: ../login.php?error=email");
    exit;
}
?>
