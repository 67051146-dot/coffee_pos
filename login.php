<?php
session_start(); 
include 'db_connect.php'; 

// ดักจับ: ถ้าล็อกอินค้างไว้อยู่แล้ว ให้ข้ามหน้านี้ไปเลย (Auto-redirect)
if (isset($_SESSION['emp_id'])) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? "dashboard.php" : "index.php"));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $conn->real_escape_string($_POST['username']); 
    $pass = $_POST['password'];
    
    // ดึงข้อมูลโดยใช้ชื่อคอลัมน์ที่ตรงกับ SQL
    $res = $conn->query("SELECT * FROM Employee WHERE Employee_username='$user'");
    
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        
        // เช็คที่คอลัมน์ Employee_password (รองรับทั้ง 1234 และ Hash)
        if ($pass === $row['Employee_password'] || password_verify($pass, $row['Employee_password'])) {
            $_SESSION['emp_id'] = $row['Employee_id']; 
            $_SESSION['emp_name'] = $row['Employee_name']; 
            $_SESSION['role'] = $row['Role'];
            
            // แอดมินไปหน้า dashboard, user ทั่วไปไปหน้าร้าน (index)
            header("Location: " . ($row['Role'] == 'admin' ? "dashboard.php" : "index.php")); 
            exit();
        }
    }
    $error = "❌ ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Login | Coffee POS</title>
    <style>
        body{background:#343a40;display:flex;justify-content:center;align-items:center;height:100vh;font-family:Tahoma;}
        .box{background:#fff;padding:30px;border-radius:8px;width:300px;text-align:center; box-shadow: 0 4px 8px rgba(0,0,0,0.2);}
        input,button{width:100%;padding:10px;margin:10px 0;box-sizing:border-box; border:1px solid #ccc; border-radius:4px;}
        button{background:#007bff;color:#fff;border:none;cursor:pointer; font-weight:bold; font-size:16px;}
        button:hover{background:#0056b3;}
    </style>
</head>
<body>
    <div class="box">
        <h2>☕ Coffee Madness</h2>
        <p>เข้าสู่ระบบ</p>
        <?php if(isset($error)) echo "<p style='color:red; background:#f8d7da; padding:5px; border-radius:4px;'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">ล็อกอิน</button>
        </form>
    </div>
</body>
</html>