<?php
$host = "localhost";     // السيرفر
$user = "root";          // اسم المستخدم
$pass = "";              // كلمة المرور
$db   = "mydb";          // اسم قاعدة البيانات

// اتصال بقاعدة البيانات
$conn = new mysqli($host, $user, $pass, $db);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}

echo "Connexion réussie !";
?>