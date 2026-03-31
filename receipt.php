<?php 
session_start(); 
include 'db_connect.php'; 

// ป้องกัน SQL Injection โดยบังคับให้ id เป็นตัวเลขเท่านั้น
$oid = isset($_GET['id']) ? (int)$_GET['id'] : 0; 

// ดึงข้อมูลบิล
$order_query = $conn->query("SELECT o.*, p.Payment_type, p.Receive_amount, p.Change_amount, e.Employee_name, c.Customer_phone FROM Orders o JOIN Payment p ON o.Order_id = p.Order_id JOIN Employee e ON o.Employee_id = e.Employee_id LEFT JOIN Customer c ON o.Customer_id = c.Customer_id WHERE o.Order_id = '$oid'");

$order = $order_query->fetch_assoc();
if(!$order) { exit("<h2 style='text-align:center;'>ไม่พบข้อมูลใบเสร็จนี้</h2>"); }

// ดึงรายการเครื่องดื่ม
$details = $conn->query("SELECT d.Quantity, d.Unit_price, m.Menu_name FROM OrderDetail d JOIN Menu m ON d.Menu_id = m.Menu_id WHERE d.Order_id = '$oid'");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ใบเสร็จรับเงิน #<?php echo $oid; ?></title>
    <style> 
        body{font-family: monospace; background:#ccc; display:flex; justify-content:center; padding:20px; font-size: 14px;} 
        .receipt{background:#fff; width:300px; padding:20px; text-align:center; box-shadow:0 0 10px rgba(0,0,0,0.1);} 
        .line{border-bottom:1px dashed #000; margin:10px 0;} 
        .item{display:flex; justify-content:space-between; text-align:left; margin-bottom: 5px;} 
        @media print{ 
            body{background:#fff; padding:0;} 
            .receipt{box-shadow:none; width:100%; padding:0;} 
            .no-print{display:none;} 
        } 
    </style>
</head>
<body>
    <div class="receipt">
        <h2>☕ Coffee Madness By Kafo</h2>
        <p style="margin: 5px 0;">ใบเสร็จรับเงิน / Receipt</p>
        <p style="margin: 5px 0;">บิล #<?php echo str_pad($oid, 5, "0", STR_PAD_LEFT); ?></p>
        <p style="margin: 5px 0;">วันที่: <?php echo date("d/m/Y", strtotime($order['Order_date'])) . " " . $order['Order_time']; ?></p>
        <p style="margin: 5px 0;">พนักงาน: <?php echo $order['Employee_name']; ?></p>
        <?php if($order['Customer_phone']) echo "<p style='margin: 5px 0;'>สมาชิกลูกค้า: {$order['Customer_phone']}</p>"; ?>
        
        <div class="line"></div>
        
        <?php 
        while($d = $details->fetch_assoc()) {
            $total_item = $d['Quantity'] * $d['Unit_price'];
            echo "<div class='item'>
                    <span>{$d['Quantity']}x {$d['Menu_name']}</span>
                    <span>" . number_format($total_item, 2) . " ฿</span>
                  </div>"; 
        }
        ?>
        
        <div class="line"></div>
        
        <div class="item">
            <b>ยอดรวมสุทธิ (Total)</b>
            <b><?php echo number_format($order['Total_amount'], 2); ?> ฿</b>
        </div>
        <div class="item">
            <span>รับเงิน (<?php echo $order['Payment_type'] == 'Cash' ? 'เงินสด' : 'โอนเงิน'; ?>)</span>
            <span><?php echo number_format($order['Receive_amount'], 2); ?> ฿</span>
        </div>
        <div class="item">
            <span>เงินทอน (Change)</span>
            <span><?php echo number_format($order['Change_amount'], 2); ?> ฿</span>
        </div>
        
        <div class="line"></div>
        
        <p>🙏 ขอบคุณที่ใช้บริการครับ/ค่ะ 🙏</p>
        
        <button class="no-print" onclick="window.print()" style="margin-top:20px; padding:10px; width:100%; font-size:16px; cursor:pointer;">🖨️ พิมพ์ใบเสร็จ</button>
        <button class="no-print" onclick="window.location.href='index.php'" style="margin-top:10px; padding:10px; width:100%; background:#28a745; color:#fff; border:none; font-size:16px; cursor:pointer;">🔙 กลับหน้าร้าน</button>
    </div>
    
    <script> 
        // สั่งพิมพ์อัตโนมัติเมื่อเปิดหน้านี้
        window.onload = function() { window.print(); } 
    </script> 
</body>
</html>