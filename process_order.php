<?php
session_start(); include 'db_connect.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['cart'])) {
    $cart = json_decode($_POST['cart'], true); 
    $total = isset($_POST['total_amt']) ? (float)$_POST['total_amt'] : 0; 
    $receive = !empty($_POST['receive_amt']) ? (float)$_POST['receive_amt'] : 0;
    $cus_phone = $_POST['cus_phone']; $pay_type = $_POST['pay_type']; 
    
    if($pay_type == 'Transfer') { $receive = $total; $change = 0; } else { $change = $receive - $total; }
    
    $date = date("Y-m-d"); $time = date("H:i:s"); $emp_id = $_SESSION['emp_id'];
    
    $cus_id = "NULL"; $earned_points = floor($total / 50);
    if(!empty($cus_phone)){
        $check = $conn->query("SELECT Customer_id FROM Customer WHERE Customer_phone = '$cus_phone'");
        if($check->num_rows > 0) { 
            $cus_id = $check->fetch_assoc()['Customer_id']; 
            $conn->query("UPDATE Customer SET Points = Points + $earned_points WHERE Customer_id = $cus_id");
        } else { 
            $conn->query("INSERT INTO Customer (Customer_phone, Points) VALUES ('$cus_phone', $earned_points)"); 
            $cus_id = $conn->insert_id; 
        }
    }

    $conn->query("INSERT INTO Orders (Order_date, Order_time, Employee_id, Customer_id, Total_amount, Status) VALUES ('$date', '$time', '$emp_id', $cus_id, '$total', 'Pending')");
    $oid = $conn->insert_id; 
    
    $conn->query("INSERT INTO Payment (Order_id, Payment_date, Payment_type, Receive_amount, Change_amount) VALUES ('$oid', '$date', '$pay_type', '$receive', '$change')");

    foreach($cart as $item) {
        $mid = $item['id']; $qty = $item['qty']; $price = $item['price']; $opt = $item['opt'];
        $conn->query("INSERT INTO OrderDetail (Order_id, Menu_id, Quantity, Unit_price, Options) VALUES ('$oid', '$mid', '$qty', '$price', '$opt')");
        
        $recipes = $conn->query("SELECT Ingredient_id, Amount_used FROM Recipe WHERE Menu_id = '$mid'");
        while($r = $recipes->fetch_assoc()) {
            $used = $r['Amount_used'] * $qty;
            $conn->query("UPDATE Stock SET Total_stock = Total_stock - $used WHERE Ingredient_id = '{$r['Ingredient_id']}'");
        }
    }
    header("Location: receipt.php?id=$oid"); exit();
}
?>