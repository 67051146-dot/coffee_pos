<?php 
session_start(); 
if(!isset($_SESSION['emp_id'])) { header("Location: login.php"); exit(); } 
include 'db_connect.php'; 
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>POS หน้าร้าน</title>
    <style>
        body{font-family:Tahoma; margin:0; display:flex; background:#f4f4f4;} 
        .menu{width:65%; padding:20px; display:flex; gap:15px; flex-wrap:wrap; align-content: flex-start;} 
        .card{background:#fff; padding:20px; border-radius:8px; text-align:center; cursor:pointer; width:120px; box-shadow:0 2px 5px rgba(0,0,0,0.1); transition: transform 0.1s;} 
        .card:active{transform: scale(0.95);}
        .cart{width:35%; background:#fff; height:100vh; padding:20px; display:flex; flex-direction:column; box-sizing:border-box; border-left:1px solid #ddd;} 
        .nav{position:absolute; top:0; width:100%; background:#333; color:#fff; padding:10px 20px; display:flex; justify-content:space-between; box-sizing:border-box; z-index: 100;} 
        a{color:#ffc107; text-decoration:none; margin-left:15px;} 
        input, select, button{width:100%; padding:10px; margin:5px 0; box-sizing:border-box; border:1px solid #ccc; border-radius:4px;} 
        .modal{display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index: 1000;} 
        .modal-content{background:#fff; padding:20px; border-radius:8px; width:300px; text-align:center;} 
    </style>
</head>
<body>
    <div class="nav">
        <span>👤 พนักงาน: <?php echo $_SESSION['emp_name']; ?></span>
        <div>
            <a href='kds.php' target='_blank'>🖥️ จอบาริสต้า (KDS)</a> 
            <?php if($_SESSION['role']=='admin') echo "<a href='dashboard.php'>📊 Dashboard</a> <a href='admin.php'>⚙️ หลังบ้าน</a>"; ?> 
            <a href="logout.php">🚪 ออกจากระบบ</a>
        </div>
    </div>
    
    <div class="menu" style="margin-top:40px;">
        <?php 
        $m = $conn->query("SELECT * FROM Menu"); 
        while($r = $m->fetch_assoc()) {
            echo "<div class='card' onclick='openModal({$r['Menu_id']}, \"{$r['Menu_name']}\", {$r['Menu_price']})'>
                    <h3>{$r['Menu_name']}</h3><p>{$r['Menu_price']} ฿</p>
                  </div>";
        }
        ?>
    </div>
    
    <div class="cart" style="margin-top:40px;">
        <h2>🛒 รายการสั่งซื้อ</h2>
        <div id="list" style="flex-grow:1; overflow-y:auto;"></div>
        <h2 style="text-align:right;">รวม: <span id="total">0</span> ฿</h2>
        
        <form action="process_order.php" method="POST" id="form">
            <input type="hidden" name="cart" id="cart_data">
            <input type="hidden" name="total_amt" id="total_amt">
            <div style="background:#e9ecef; padding:15px; border-radius:8px;">
                <input type="text" name="cus_phone" placeholder="เบอร์โทรลูกค้า (สะสม 1 แต้ม/50฿)">
                <select name="pay_type" id="pay_type" onchange="togglePay()">
                    <option value="Cash">💵 เงินสด (Cash)</option>
                    <option value="Transfer">📱 โอนเงิน / QR Code</option>
                </select>
                <div id="cash_div">
                    รับเงินมา: <input type="number" name="receive_amt" id="receive_amt" oninput="calc()">
                    <p style="text-align:right; font-weight:bold; color:red; margin:5px 0 0 0;">เงินทอน: <span id="change">0</span> ฿</p>
                </div>
            </div>
            <button type="button" onclick="submitOrder()" style="background:#28a745; color:#fff; font-size:16px; border:none; cursor:pointer; margin-top:15px;">✅ ชำระเงิน & พิมพ์ใบเสร็จ</button>
        </form>
    </div>

    <div class="modal" id="optModal">
        <div class="modal-content">
            <h3 id="m_name"></h3>
            <select id="m_type">
                <option value="ร้อน">ร้อน (Hot)</option>
                <option value="เย็น" selected>เย็น (Iced)</option>
                <option value="ปั่น">ปั่น (Frappe)</option>
            </select>
            <select id="m_sweet">
                <option value="หวาน 100%">หวาน 100%</option>
                <option value="หวาน 50%">หวาน 50%</option>
                <option value="ไม่หวาน 0%">ไม่หวาน 0%</option>
            </select>
            <button onclick="addToCart()" style="background:#007bff; color:#fff; border:none; margin-top:10px;">ตกลง (Add)</button>
            <button onclick="document.getElementById('optModal').style.display='none'" style="background:#dc3545; color:#fff; border:none;">ยกเลิก</button>
        </div>
    </div>

    <script>
        let cart=[], total=0, tempItem={};
        
        function openModal(id, name, price) { 
            tempItem = {id, name, price}; 
            document.getElementById('m_name').innerText = name; 
            document.getElementById('optModal').style.display='flex'; 
        }
        
        function addToCart() { 
            let opt = document.getElementById('m_type').value + ', ' + document.getElementById('m_sweet').value;
            let existing = cart.find(i => i.id === tempItem.id && i.opt === opt);
            if(existing) existing.qty++; 
            else cart.push({id:tempItem.id, name:tempItem.name, price:tempItem.price, qty:1, opt:opt});
            document.getElementById('optModal').style.display='none'; 
            update(); 
        }

        // ฟังก์ชันบวก/ลบจำนวนสินค้า
        function changeQty(index, amount) {
            cart[index].qty += amount;
            if (cart[index].qty <= 0) {
                cart.splice(index, 1);
            }
            update();
        }

        // ฟังก์ชันลบสินค้านั้นทิ้งไปเลย
        function removeItem(index) {
            cart.splice(index, 1);
            update();
        }
        
        function update() { 
            let html=''; total=0; 
            cart.forEach((i, index) => { 
                html += `
                <div style="border-bottom:1px dashed #ccc; padding:10px 0; margin-bottom:5px;">
                    <b>${i.name}</b> <br>
                    <small style="color:#666;">(${i.opt})</small>
                    
                    <div style="float:right; display:flex; gap:5px; align-items:center;">
                        <button type="button" onclick="changeQty(${index}, -1)" style="background:#ffc107; border:none; border-radius:3px; width:25px; height:25px; cursor:pointer; padding:0;">-</button>
                        <span style="display:inline-block; width:20px; text-align:center;">${i.qty}</span>
                        <button type="button" onclick="changeQty(${index}, 1)" style="background:#28a745; color:white; border:none; border-radius:3px; width:25px; height:25px; cursor:pointer; padding:0;">+</button>
                        <button type="button" onclick="removeItem(${index})" style="background:#dc3545; color:white; border:none; border-radius:3px; width:25px; height:25px; cursor:pointer; padding:0;">🗑️</button>
                    </div>
                    
                    <div style="clear:both; text-align:right; font-weight:bold; color:#007bff; margin-top:5px;">
                        ${i.price * i.qty} ฿
                    </div>
                </div>`;
                total += i.price * i.qty; 
            }); 
            
            document.getElementById('list').innerHTML = html; 
            document.getElementById('total').innerText = total; 
            document.getElementById('total_amt').value = total; 
            document.getElementById('cart_data').value = JSON.stringify(cart); 
            calc(); 
        }
        
        function togglePay() { 
            document.getElementById('cash_div').style.display = document.getElementById('pay_type').value=='Cash' ? 'block' : 'none'; 
            calc(); 
        }
        
        function calc() { 
            let rec = document.getElementById('receive_amt').value; 
            let chg = rec - total; 
            document.getElementById('change').innerText = chg > 0 ? chg : 0; 
        }
        
        function submitOrder() { 
            if(cart.length===0) return alert("กรุณาเลือกเมนูก่อน!"); 
            if(document.getElementById('pay_type').value=='Cash' && document.getElementById('receive_amt').value < total) return alert("รับเงินมาไม่พอดีกับค่าสินค้า!"); 
            document.getElementById('form').submit(); 
        }
    </script>
</body>
</html>