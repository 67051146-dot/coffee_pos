<?php
session_start();
if (!isset($_SESSION['emp_id']) || $_SESSION['role'] != 'admin') { 
    exit("ไม่มีสิทธิ์เข้าถึงข้อมูล"); 
}
include 'db_connect.php';

// กำหนด Header ให้เบราว์เซอร์รู้ว่านี่คือไฟล์ Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Stock_Report_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head><meta http-equiv="Content-type" content="text/html;charset=utf-8" /></head>';
echo '<body>';
echo '<h2 style="text-align:center;">รายงานสรุปสินค้าคงคลัง (Stock Report)</h2>';
echo '<p style="text-align:center;">ข้อมูล ณ วันที่: ' . date('d/m/Y H:i:s') . '</p>';
echo '<table border="1" style="border-collapse: collapse; width: 100%; text-align: center;">';
echo '<tr style="background-color: #007bff; color: white;">
        <th>รหัส</th>
        <th>ชื่อวัตถุดิบ</th>
        <th style="background-color: #17a2b8;">ประวัติการรับเข้า (แยกตามวัน)</th>
        <th style="background-color: #28a745;">ยอดรับเข้ารวมทั้งหมด (In)</th>
        <th style="background-color: #dc3545;">ยอดใช้ไปทั้งหมด (Out)</th>
        <th style="background-color: #ffc107; color: black;">คงเหลือปัจจุบัน (Balance)</th>
        <th>หน่วยนับ</th>
      </tr>';

$ingredients = $conn->query("SELECT i.Ingredient_id, i.Ingredient_name, i.Minimum_level, i.Unit, s.Total_stock FROM Ingredient i LEFT JOIN Stock s ON i.Ingredient_id = s.Ingredient_id");

while ($ing = $ingredients->fetch_assoc()) {
    $id = $ing['Ingredient_id'];
    
    // ดึงประวัติรับเข้า "แยกตามวัน" (รวมยอดของแต่ละวันให้)
    $log_query = $conn->query("SELECT DATE(Log_date) as log_date, SUM(Added_qty) as sum_qty FROM StockLog WHERE Ingredient_id = '$id' AND Log_date IS NOT NULL GROUP BY DATE(Log_date) ORDER BY log_date ASC");
    
    $in_details = "";
    $total_in = 0;
    
    if($log_query->num_rows > 0) {
        while($log = $log_query->fetch_assoc()) {
            $date_formatted = date("d/m/Y", strtotime($log['log_date']));
            $in_details .= $date_formatted . " ➔ <b>+" . $log['sum_qty'] . "</b><br>";
            $total_in += $log['sum_qty'];
        }
    } else {
        $in_details = "-";
    }
    
    // คำนวณยอดใช้ไปทั้งหมด (หักตามสูตร)
    $out_query = $conn->query("
        SELECT SUM(r.Amount_used * d.Quantity) as sum_out 
        FROM OrderDetail d 
        JOIN Orders o ON d.Order_id = o.Order_id 
        JOIN Recipe r ON d.Menu_id = r.Menu_id 
        WHERE o.Status != 'Cancelled' AND r.Ingredient_id = '$id'
    ");
    $total_out = $out_query->fetch_assoc()['sum_out'];
    $total_out = $total_out ? $total_out : 0;

    $balance_style = ($ing['Total_stock'] <= $ing['Minimum_level']) ? "color: red; font-weight: bold;" : "";

    echo "<tr>
            <td>{$ing['Ingredient_id']}</td>
            <td style='text-align: left;'><b>{$ing['Ingredient_name']}</b></td>
            <td style='text-align: left; vertical-align: top;'>{$in_details}</td>
            <td style='color: green; font-weight: bold;'>+{$total_in}</td>
            <td style='color: red; font-weight: bold;'>-{$total_out}</td>
            <td style='{$balance_style}'>{$ing['Total_stock']}</td>
            <td>{$ing['Unit']}</td>
          </tr>";
}
echo '</table>';
echo '<br><br><h3>📝 รายการบันทึกคีย์รับเข้าสต็อก (Detailed Log)</h3>';
echo '<table border="1" style="border-collapse: collapse; width: 100%; text-align: center;">';
echo '<tr style="background-color: #6c757d; color: white;">
        <th>วันที่-เวลา ที่ทำรายการ</th>
        <th>วัตถุดิบ</th>
        <th>จำนวนที่รับเข้า</th>
        <th>พนักงานผู้บันทึก</th>
      </tr>';
      
$all_logs = $conn->query("
    SELECT l.Log_date, l.Added_qty, i.Ingredient_name, i.Unit, e.Employee_name 
    FROM StockLog l 
    JOIN Ingredient i ON l.Ingredient_id = i.Ingredient_id 
    LEFT JOIN Employee e ON l.Employee_id = e.Employee_id
    WHERE l.Log_date IS NOT NULL
    ORDER BY l.Log_date DESC
");

if($all_logs && $all_logs->num_rows > 0) {
    while($al = $all_logs->fetch_assoc()) {
        $emp_name = $al['Employee_name'] ? $al['Employee_name'] : 'Admin';
        echo "<tr>
                <td>{$al['Log_date']}</td>
                <td style='text-align: left;'>{$al['Ingredient_name']}</td>
                <td style='color: green;'>+{$al['Added_qty']} {$al['Unit']}</td>
                <td>{$emp_name}</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='4'>ยังไม่มีประวัติการรับเข้า</td></tr>";
}
echo '</table>';

echo '</body></html>';
?>