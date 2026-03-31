<?php 
session_start(); include 'db_connect.php'; 
if(isset($_GET['done_id'])) {
    $conn->query("UPDATE Orders SET Status = 'Completed' WHERE Order_id = " . $_GET['done_id']);
    header("Location: kds.php"); exit();
}
?>
<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>บาริสต้า (KDS)</title>
<meta http-equiv="refresh" content="5"> <style>body{font-family:Tahoma; background:#222; color:#fff; padding:20px;} .grid{display:flex; gap:15px; flex-wrap:wrap;} .ticket{background:#fff; color:#000; padding:15px; border-radius:8px; width:250px; box-shadow:0 4px 8px rgba(0,0,0,0.3);} .ticket h3{margin-top:0; border-bottom:2px solid #ccc; padding-bottom:5px;} .btn{background:#28a745; color:#fff; width:100%; padding:10px; border:none; cursor:pointer; font-size:16px; margin-top:10px; border-radius:4px;}</style></head>
<body>
    <h2>☕ หน้าจอบาริสต้า (Kitchen Display System) <a href="index.php" style="color:#ffc107; font-size:16px; margin-left:20px;">กลับหน้าร้าน</a></h2>
    <div class="grid">
        <?php 
        $orders = $conn->query("SELECT Order_id, Order_time FROM Orders WHERE Status = 'Pending' ORDER BY Order_time ASC");
        while($o = $orders->fetch_assoc()) {
            echo "<div class='ticket'><h3>คิวที่ #{$o['Order_id']} <span style='float:right; font-size:14px; color:red;'>{$o['Order_time']}</span></h3><ul>";
            $details = $conn->query("SELECT m.Menu_name, d.Quantity, d.Options FROM OrderDetail d JOIN Menu m ON d.Menu_id = m.Menu_id WHERE d.Order_id = {$o['Order_id']}");
            while($d = $details->fetch_assoc()) {
                echo "<li><b>{$d['Quantity']}x {$d['Menu_name']}</b><br><small style='color:#666;'>- {$d['Options']}</small></li>";
            }
            echo "</ul><button class='btn' onclick='window.location.href=\"kds.php?done_id={$o['Order_id']}\"'>✅ เสิร์ฟแล้ว</button></div>";
        }
        if($orders->num_rows == 0) echo "<h3 style='color:#888;'>รอรับออเดอร์...</h3>";
        ?>
    </div>
</body></html>