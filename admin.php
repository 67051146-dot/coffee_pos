<?php 
session_start(); 
if (!isset($_SESSION['emp_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: index.php"); 
    exit(); 
} 
include 'db_connect.php'; 

// เพิ่มพนักงาน + เข้ารหัสผ่าน (Security)
if(isset($_POST['add_emp'])) { 
    $name = $_POST['e_name']; $role = $_POST['e_role']; $user = $_POST['e_user']; 
    $pass = password_hash($_POST['e_pass'], PASSWORD_DEFAULT); 
    $conn->query("INSERT INTO Employee (Employee_name, Role, Employee_username, Employee_password) VALUES ('$name', '$role', '$user', '$pass')"); 
    header("Location: admin.php"); exit(); 
}
// ลบพนักงาน
if(isset($_GET['del_emp'])) {
    $id = $_GET['del_emp'];
    $conn->query("DELETE FROM Employee WHERE Employee_id = '$id'");
    header("Location: admin.php"); exit(); 
}

// เพิ่มเมนู 
if(isset($_POST['add_menu'])) { 
    $name = $_POST['m_name']; $price = $_POST['m_price']; 
    $conn->query("INSERT INTO Menu (Menu_name, Menu_price) VALUES ('$name', '$price')"); 
    header("Location: admin.php"); exit(); 
}
// บันทึกการแก้ไขเมนู (Update)
if(isset($_POST['edit_menu_save'])) {
    $id = $_POST['edit_m_id']; $name = $_POST['m_name']; $price = $_POST['m_price'];
    $conn->query("UPDATE Menu SET Menu_name = '$name', Menu_price = '$price' WHERE Menu_id = '$id'");
    header("Location: admin.php"); exit();
}
// ลบเมนู
if(isset($_GET['del_menu'])) {
    $id = $_GET['del_menu'];
    $conn->query("DELETE FROM Menu WHERE Menu_id = '$id'");
    $conn->query("DELETE FROM Recipe WHERE Menu_id = '$id'"); 
    header("Location: admin.php"); exit(); 
}

// เพิ่มวัตถุดิบใหม่
if(isset($_POST['add_ing'])) { 
    $name = $_POST['i_name']; $min = $_POST['i_min']; $unit = $_POST['i_unit']; 
    $conn->query("INSERT INTO Ingredient (Ingredient_name, Minimum_level, Unit) VALUES ('$name', '$min', '$unit')"); 
    $last_id = $conn->insert_id;
    $conn->query("INSERT INTO Stock (Ingredient_id, Total_stock) VALUES ('$last_id', 0)"); 
    header("Location: admin.php"); exit(); 
}

// ผูกสูตรชง (Recipe)
if(isset($_POST['add_recipe'])) { 
    $m_id = $_POST['r_menu']; $i_id = $_POST['r_ing']; $amt = $_POST['r_amt']; 
    $conn->query("INSERT INTO Recipe (Menu_id, Ingredient_id, Amount_used) VALUES ('$m_id', '$i_id', '$amt')"); 
    header("Location: admin.php"); exit(); 
}
// ลบสูตรชง
if(isset($_GET['del_recipe_menu']) && isset($_GET['del_recipe_ing'])) {
    $m_id = $_GET['del_recipe_menu']; $i_id = $_GET['del_recipe_ing'];
    $conn->query("DELETE FROM Recipe WHERE Menu_id = '$m_id' AND Ingredient_id = '$i_id'");
    header("Location: admin.php"); exit(); 
}

// รับของเข้าสต็อก
if(isset($_POST['add_stock'])) { 
    $id = $_POST['s_ing']; $qty = $_POST['s_qty']; 
    $emp_id = $_SESSION['emp_id'];
    $conn->query("UPDATE Stock SET Total_stock = Total_stock + $qty WHERE Ingredient_id = '$id'"); 
    $conn->query("INSERT INTO StockLog (Ingredient_id, Added_qty, Log_date, Employee_id) VALUES ('$id', '$qty', NOW(), '$emp_id')"); 
    header("Location: admin.php"); exit(); 
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ตั้งค่าหลังบ้าน (Admin Panel)</title>
    <style>
        body{font-family:Tahoma; background:#f4f4f4; padding:20px; margin:0;} 
        .header{background:#333; color:#fff; padding:15px 20px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;}
        .header a{color:#fff; text-decoration:none; padding:8px 15px; border-radius:4px; margin-left:10px;}
        .btn-pos{background:#28a745;} .btn-dash{background:#007bff;} .btn-out{background:#dc3545;}
        .grid{display:grid; grid-template-columns: 1fr 1fr; gap:20px;} 
        .card{background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 4px rgba(0,0,0,0.1); margin-bottom:20px;} 
        input, select, button{width:100%; padding:8px; margin:5px 0; box-sizing:border-box; border:1px solid #ccc; border-radius:4px;} 
        button{background:#333; color:#fff; cursor:pointer; font-weight:bold; border:none; padding:10px;} 
        button:hover{opacity:0.9;}
        table{width:100%; border-collapse:collapse; margin-top:10px; font-size:14px;} 
        th,td{padding:8px; border-bottom:1px solid #ddd; text-align:left;}
        th{background-color:#f8f9fa;}
        .btn-del{background:#dc3545; color:white; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;}
        hr{border:0; border-top:1px dashed #ccc; margin:20px 0;}
    </style>
</head>
<body>
    <div class="header">
        <h2 style="margin:0;">⚙️ ระบบจัดการหลังบ้าน (Admin Panel)</h2>
        <div>
            <a href="dashboard.php" class="btn-dash">📊 ดูยอดขาย (Dashboard)</a>
            <a href="index.php" class="btn-pos">🛒 ไปหน้าร้าน (POS)</a>
            <a href="logout.php" class="btn-out">🚪 ออกจากระบบ</a> 
        </div>
    </div>

    <div class="grid">
        <div>
            <div class="card">
                <h3>👥 1. จัดการพนักงาน</h3>
                <form method="POST">
                    ชื่อ-สกุล: <input type="text" name="e_name" required> 
                    ตำแหน่ง: <select name="e_role"><option value="user">พนักงานหน้าร้าน (User)</option><option value="admin">ผู้จัดการ (Admin)</option></select> 
                    Username: <input type="text" name="e_user" required> 
                    Password: <input type="password" name="e_pass" required> 
                    <button type="submit" name="add_emp">➕ เพิ่มพนักงาน</button>
                </form>
                <table>
                    <tr><th>ชื่อ</th><th>ตำแหน่ง</th><th>Username</th><th>จัดการ</th></tr>
                    <?php 
                    $emps = $conn->query("SELECT * FROM Employee"); 
                    while($e = $emps->fetch_assoc()) {
                        $user_col = $e['Employee_username'];
                        echo "<tr>
                                <td>{$e['Employee_name']}</td><td>{$e['Role']}</td><td>{$user_col}</td>
                                <td><a href='?del_emp={$e['Employee_id']}' class='btn-del' onclick='return confirm(\"แน่ใจหรือไม่ที่จะลบพนักงานคนนี้?\");'>🗑️ ลบ</a></td>
                              </tr>"; 
                    }
                    ?>
                </table>
            </div>

            <div class="card">
                <h3>☕ 2. จัดการเมนูเครื่องดื่ม</h3>
                <form method="POST">
                    ชื่อเมนู: <input type="text" name="m_name" required> 
                    ราคาขาย (บาท): <input type="number" name="m_price" required> 
                    <button type="submit" name="add_menu">➕ เพิ่มเมนู</button>
                </form>
                <table>
                    <tr><th>รหัส</th><th>ชื่อเมนู</th><th>ราคา</th><th>จัดการ</th></tr>
                    <?php 
                    $menus = $conn->query("SELECT * FROM Menu"); 
                    while($m = $menus->fetch_assoc()) {
                        if(isset($_GET['edit_menu_id']) && $_GET['edit_menu_id'] == $m['Menu_id']) {
                            echo "<tr style='background:#fff3cd;'>
                                    <form method='POST'>
                                        <td>{$m['Menu_id']} <input type='hidden' name='edit_m_id' value='{$m['Menu_id']}'></td>
                                        <td><input type='text' name='m_name' value='{$m['Menu_name']}' required style='width:90%; padding:4px;'></td>
                                        <td><input type='number' name='m_price' value='{$m['Menu_price']}' required style='width:70%; padding:4px;'> ฿</td>
                                        <td>
                                            <button type='submit' name='edit_menu_save' style='background:#28a745; padding:4px 8px; font-size:12px; margin-bottom:2px;'>💾 บันทึก</button>
                                            <a href='admin.php' style='background:#6c757d; color:#fff; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px; display:inline-block;'>❌ ยกเลิก</a>
                                        </td>
                                    </form>
                                  </tr>";
                        } else {
                            echo "<tr>
                                    <td>{$m['Menu_id']}</td><td>{$m['Menu_name']}</td><td>{$m['Menu_price']} ฿</td>
                                    <td>
                                        <a href='?edit_menu_id={$m['Menu_id']}' style='background:#ffc107; color:#000; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;'>✏️ แก้ไข</a>
                                        <a href='?del_menu={$m['Menu_id']}' class='btn-del' onclick='return confirm(\"แน่ใจหรือไม่? การลบเมนูจะทำให้สูตรชงของเมนูนี้ถูกลบไปด้วย\");'>🗑️ ลบ</a>
                                    </td>
                                  </tr>"; 
                        }
                    }
                    ?>
                </table>
            </div>
        </div>

        <div>
            <div class="card">
                <h3>🧪 3. สร้างวัตถุดิบ & ผูกสูตรชง (Recipe)</h3>
                <form method="POST" style="background:#f9f9f9; padding:10px; border-radius:4px; margin-bottom:15px;">
                    <b>ขั้นตอน A: เพิ่มวัตถุดิบใหม่</b><br>
                    ชื่อ: <input type="text" name="i_name" placeholder="เช่น เมล็ดกาแฟ, นมสด" required> 
                    แจ้งเตือนเมื่อเหลือน้อยกว่า: <input type="number" step="0.01" name="i_min" required> 
                    หน่วยนับ: <input type="text" name="i_unit" placeholder="เช่น กรัม, ml, ปั๊ม" required> 
                    <button type="submit" name="add_ing">➕ เพิ่มวัตถุดิบเข้าสารบบ</button>
                </form>

                <form method="POST" style="background:#eef6ff; padding:10px; border-radius:4px;">
                    <b>ขั้นตอน B: ผูกสูตรชง (หักสต็อกอัตโนมัติ)</b><br>
                    เมนู: <select name="r_menu"><?php $mm=$conn->query("SELECT * FROM Menu"); while($r=$mm->fetch_assoc()) echo "<option value='{$r['Menu_id']}'>{$r['Menu_name']}</option>"; ?></select> 
                    ใช้วัตถุดิบ: <select name="r_ing"><?php $ii=$conn->query("SELECT * FROM Ingredient"); while($r=$ii->fetch_assoc()) echo "<option value='{$r['Ingredient_id']}'>{$r['Ingredient_name']} ({$r['Unit']})</option>"; ?></select> 
                    ปริมาณที่ใช้ต่อ 1 แก้ว: <input type="number" step="0.01" name="r_amt" required> 
                    <button type="submit" name="add_recipe" style="background:#007bff;">🔗 บันทึกสูตร</button>
                </form>

                <h4 style="margin-top:20px; border-bottom:2px solid #007bff; padding-bottom:5px;">📋 ตารางสูตรชงที่ผูกไว้</h4>
                <table>
                    <tr><th>เมนู</th><th>วัตถุดิบที่ใช้</th><th>ปริมาณ/แก้ว</th><th>ลบสูตร</th></tr>
                    <?php 
                    $recipes = $conn->query("SELECT m.Menu_id, m.Menu_name, i.Ingredient_id, i.Ingredient_name, r.Amount_used, i.Unit FROM Recipe r JOIN Menu m ON r.Menu_id = m.Menu_id JOIN Ingredient i ON r.Ingredient_id = i.Ingredient_id ORDER BY m.Menu_name"); 
                    while($rc = $recipes->fetch_assoc()) {
                        echo "<tr>
                                <td><b>{$rc['Menu_name']}</b></td>
                                <td>{$rc['Ingredient_name']}</td>
                                <td>{$rc['Amount_used']} {$rc['Unit']}</td>
                                <td><a href='?del_recipe_menu={$rc['Menu_id']}&del_recipe_ing={$rc['Ingredient_id']}' class='btn-del' onclick='return confirm(\"ลบส่วนผสมนี้ออกจากสูตร?\");'>❌ ลบ</a></td>
                              </tr>"; 
                    }
                    if($recipes->num_rows == 0) echo "<tr><td colspan='4' style='text-align:center;'>ยังไม่มีการผูกสูตร</td></tr>";
                    ?>
                </table>
            </div>

            <div class="card">
                <h3>📦 4. รับของเข้าสต็อก (Inventory)</h3>
                <form method="POST">
                    เลือกวัตถุดิบ: <select name="s_ing">
                    <?php $ss=$conn->query("SELECT s.Ingredient_id, i.Ingredient_name, s.Total_stock, i.Unit FROM Stock s JOIN Ingredient i ON s.Ingredient_id = i.Ingredient_id"); while($r=$ss->fetch_assoc()) echo "<option value='{$r['Ingredient_id']}'>{$r['Ingredient_name']} (มีอยู่: {$r['Total_stock']} {$r['Unit']})</option>"; ?>
                    </select> 
                    รับเข้า: <input type="number" step="0.01" name="s_qty" required> 
                    <button type="submit" name="add_stock" style="background:#28a745;">📥 บันทึกรับเข้า</button>
                </form>
                
                <hr>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h4 style="margin: 0;">ประวัติการรับเข้า:</h4>
                    <a href="export_stock.php" target="_blank" style="background: #17a2b8; color: white; padding: 5px 15px; text-decoration: none; border-radius: 4px; font-size: 14px;">📊 โหลด Excel</a>
                </div>

                <table>
                    <tr><th>วันที่-เวลา</th><th>วัตถุดิบ</th><th>รับเข้า</th></tr>
                    <?php $logs = $conn->query("SELECT l.Log_date, l.Added_qty, i.Ingredient_name, i.Unit FROM StockLog l JOIN Ingredient i ON l.Ingredient_id = i.Ingredient_id ORDER BY l.Log_id DESC LIMIT 5"); while($l = $logs->fetch_assoc()) echo "<tr><td>{$l['Log_date']}</td><td>{$l['Ingredient_name']}</td><td style='color:green;'>+{$l['Added_qty']} {$l['Unit']}</td></tr>"; ?>
                </table>
            </div>
        </div>
    </div>
</body>
</html>