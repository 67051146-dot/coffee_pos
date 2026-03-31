<?php
session_start(); include 'db_connect.php';
if($_SESSION['role'] != 'admin') exit("No Permission");

if(isset($_GET['id'])) {
    $oid = $_GET['id'];
    // เปลี่ยนสถานะบิล
    $conn->query("UPDATE Orders SET Status = 'Cancelled' WHERE Order_id = '$oid'");
    
    // ดึงข้อมูลว่าสั่งอะไรไปบ้าง เพื่อคืนวัตถุดิบ
    $details = $conn->query("SELECT Menu_id, Quantity FROM OrderDetail WHERE Order_id = '$oid'");
    while($d = $details->fetch_assoc()) {
        $mid = $d['Menu_id']; $qty = $d['Quantity'];
        $recipes = $conn->query("SELECT Ingredient_id, Amount_used FROM Recipe WHERE Menu_id = '$mid'");
        while($r = $recipes->fetch_assoc()) {
            $used = $r['Amount_used'] * $qty;
            $conn->query("UPDATE Stock SET Total_stock = Total_stock + $used WHERE Ingredient_id = '{$r['Ingredient_id']}'");
        }
    }

    // หักแต้มลูกค้าคืน (ถ้ามีเบอร์โทร)
    $order = $conn->query("SELECT Customer_id, Total_amount FROM Orders WHERE Order_id = '$oid'")->fetch_assoc();
    if($order['Customer_id']) {
        $pts = floor($order['Total_amount'] / 50);
        $conn->query("UPDATE Customer SET Points = Points - $pts WHERE Customer_id = '{$order['Customer_id']}'");
    }

    echo "<script>alert('ยกเลิกบิลและคืนสต็อกเรียบร้อยแล้ว!'); window.location.href='dashboard.php';</script>";
}
?>