<?php 
session_start(); 
if (!isset($_SESSION['emp_id']) || $_SESSION['role'] != 'admin') { header("Location: index.php"); exit(); } 
include 'db_connect.php'; 

// ตั้งค่าวันที่สำหรับการกรองข้อมูล (ค่าเริ่มต้นคือวันที่ 1 ถึงวันสุดท้ายของเดือนปัจจุบัน)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date("Y-m-01");
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date("Y-m-t");

// คำนวณยอดขายรวมตามช่วงเวลาที่เลือก
$sales_query = $conn->query("SELECT SUM(Total_amount) as total FROM Orders WHERE Order_date BETWEEN '$start_date' AND '$end_date' AND Status != 'Cancelled'");
$sales = $sales_query->fetch_assoc()['total'];

// ดึงข้อมูลทำกราฟยอดขายรายวัน (ตามช่วงเวลาที่เลือก)
$chart_query = $conn->query("SELECT Order_date, SUM(Total_amount) as total FROM Orders WHERE Order_date BETWEEN '$start_date' AND '$end_date' AND Status != 'Cancelled' GROUP BY Order_date ORDER BY Order_date ASC");
$d_labels = []; $d_data = [];
while($r = $chart_query->fetch_assoc()) { 
    $d_labels[] = date("d/m", strtotime($r['Order_date'])); 
    $d_data[] = $r['total']; 
}

// เมนูขายดี (ในช่วงเวลาที่เลือก)
$top_menu = $conn->query("SELECT m.Menu_name, SUM(d.Quantity) as q FROM OrderDetail d JOIN Orders o ON d.Order_id=o.Order_id JOIN Menu m ON d.Menu_id=m.Menu_id WHERE o.Order_date BETWEEN '$start_date' AND '$end_date' AND o.Status != 'Cancelled' GROUP BY d.Menu_id ORDER BY q DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard & สรุปยอดขายรายเดือน</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body{font-family:Tahoma; background:#f4f4f4; padding:20px;} 
        .box{background:#fff; padding:20px; border-radius:8px; margin-bottom:20px; box-shadow:0 2px 4px rgba(0,0,0,0.1);} 
        .grid{display:flex; gap:20px;} 
        .col{flex:1; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 4px rgba(0,0,0,0.1);}
        table{width:100%; border-collapse:collapse; margin-top:10px;} 
        th,td{padding:10px; border-bottom:1px solid #ddd; text-align:left;}
        th{background-color: #f8f9fa;}
        .filter-form{background:#e9ecef; padding:15px; border-radius:8px; margin-bottom:20px; display:inline-block;}
        .filter-form input{padding:8px; border:1px solid #ccc; border-radius:4px; margin:0 10px;}
        .btn-filter{background:#007bff; color:#fff; border:none; padding:10px 15px; border-radius:4px; cursor:pointer;}
    </style>
</head>
<body>
    <h2>📊 แดชบอร์ดสรุปข้อมูล (Admin) 
        <a href="index.php" style="background:#28a745; color:#fff; padding:5px 10px; text-decoration:none; border-radius:4px; margin-left:15px;">🛒 กลับหน้าร้าน</a>
        <a href="admin.php" style="background:#6c757d; color:#fff; padding:5px 10px; text-decoration:none; border-radius:4px; margin-left:10px;">⚙️ หลังบ้าน</a>
    </h2>

    <div class="filter-form">
        <form method="GET">
            <b>📅 เลือกช่วงเวลา:</b> 
            ตั้งแต่ <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
            ถึง <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
            <button type="submit" class="btn-filter">🔍 ค้นหา / ดูยอด</button>
        </form>
    </div>
    
    <div class="box" style="border-left: 5px solid #007bff;">
        <h1 style="color:#007bff; margin:0;">💰 ยอดขายรวม: <?php echo number_format($sales ? $sales : 0, 2); ?> ฿</h1>
        <p style="color:#666; margin-top:5px;">(ยอดขายสุทธิ ตั้งแต่วันที่ <?php echo date("d/m/Y", strtotime($start_date)); ?> ถึง <?php echo date("d/m/Y", strtotime($end_date)); ?>)</p>
    </div>
    
    <div class="grid">
        <div class="col" style="flex:2;">
            <h3>📈 แนวโน้มยอดขายรายวัน</h3>
            <canvas id="salesChart"></canvas>
        </div>

        <div class="col">
            <h3>🏆 5 อันดับเมนูขายดี</h3>
            <ul>
                <?php 
                while($t = $top_menu->fetch_assoc()) echo "<li>{$t['Menu_name']} - {$t['q']} แก้ว</li>"; 
                if($top_menu->num_rows == 0) echo "<li style='color:#888;'>ยังไม่มีข้อมูล</li>";
                ?>
            </ul>
            
            <h3 style="color:red; margin-top:30px;">⚠️ แจ้งเตือนของใกล้หมด</h3>
            <ul>
                <?php 
                $alerts = $conn->query("SELECT i.Ingredient_name, s.Total_stock, i.Unit FROM Stock s JOIN Ingredient i ON s.Ingredient_id = i.Ingredient_id WHERE s.Total_stock <= i.Minimum_level"); 
                while($a = $alerts->fetch_assoc()) echo "<li><b>{$a['Ingredient_name']}</b> เหลือ {$a['Total_stock']} {$a['Unit']}</li>"; 
                if($alerts->num_rows == 0) echo "<li style='color:green;'>✅ วัตถุดิบทุกรายการมีเพียงพอ</li>";
                ?>
            </ul>
        </div>
    </div>

    <div class="box">
        <h3>📝 ประวัติการขาย (ช่วงเวลาที่เลือก)</h3>
        <table>
            <tr>
                <th>บิล #</th>
                <th>วันที่-เวลา</th>
                <th>พนักงาน</th>
                <th>ยอดเงิน</th>
                <th>สถานะ</th>
                <th>จัดการ</th>
            </tr>
        <?php 
        $orders = $conn->query("SELECT o.Order_id, o.Order_date, o.Order_time, o.Total_amount, o.Status, e.Employee_name FROM Orders o JOIN Employee e ON o.Employee_id = e.Employee_id WHERE o.Order_date BETWEEN '$start_date' AND '$end_date' ORDER BY o.Order_date DESC, o.Order_time DESC");
        while($o = $orders->fetch_assoc()) {
            $st = $o['Status'] == 'Cancelled' ? "<span style='color:red;'>ยกเลิกแล้ว</span>" : ($o['Status'] == 'Completed' ? "<span style='color:green;'>เสร็จสิ้น</span>" : "<span style='color:orange;'>รอชง..</span>");
            $datetime = date("d/m", strtotime($o['Order_date'])) . " " . $o['Order_time'];
            
            echo "<tr>
                    <td><b>{$o['Order_id']}</b></td>
                    <td>{$datetime}</td>
                    <td>{$o['Employee_name']}</td>
                    <td>{$o['Total_amount']} ฿</td>
                    <td>$st</td>";
            
            // ปุ่มพิมพ์สลิปย้อนหลัง
            echo "<td><a href='receipt.php?id={$o['Order_id']}' target='_blank' style='background:#17a2b8; color:#fff; padding:5px 10px; text-decoration:none; border-radius:4px; font-size:12px; margin-right:5px;'>🖨️ พิมพ์สลิป</a>";
            
            // ปุ่มยกเลิกบิล (แสดงเฉพาะบิลที่ยังไม่ถูกยกเลิก)
            if($o['Status'] != 'Cancelled') {
                echo "<a href='void_order.php?id={$o['Order_id']}' style='background:#dc3545; color:#fff; padding:5px 10px; text-decoration:none; border-radius:4px; font-size:12px;' onclick='return confirm(\"ยกเลิกบิลและดึงสต็อกคืน?\")'>🗑️ ยกเลิกบิล</a>";
            }
            echo "</td></tr>";
        }
        if($orders->num_rows == 0) echo "<tr><td colspan='6' style='text-align:center;'>ยังไม่มีรายการขายในช่วงเวลานี้</td></tr>";
        ?>
        </table>
    </div>
    
    <script>
        new Chart(document.getElementById('salesChart'), {
            type: 'bar',
            data: { 
                labels: <?php echo json_encode(array_values($d_labels)); ?>, 
                datasets: [{ 
                    label: 'ยอดขายสุทธิ (บาท)', 
                    data: <?php echo json_encode(array_values($d_data)); ?>, 
                    backgroundColor: '#007bff',
                    borderRadius: 4
                }] 
            },
            options: { scales: { y: { beginAtZero: true } } }
        });
    </script>
</body>
</html>