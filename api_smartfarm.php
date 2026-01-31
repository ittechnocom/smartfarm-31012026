<?php
header('Content-Type: application/json');

// ตั้งค่าการเชื่อมต่อฐานข้อมูล
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "smart_farm";

date_default_timezone_set("Asia/Bangkok");

// สร้างการเชื่อมต่อ
$conn = new mysqli($servername, $username, $password, $dbname);

// เช็คการเชื่อมต่อ
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Connection failed"]);
    exit;
}

// รับ action จาก GET parameter
$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. บันทึกข้อมูลเซ็นเซอร์
if ($action == 'save_log') {
    $temp = isset($_GET['temperature']) ? floatval($_GET['temperature']) : 0;
    $hum = isset($_GET['humidity']) ? floatval($_GET['humidity']) : 0;
    $date = date("Y-m-d H:i:s");

    $sql_insert = "INSERT INTO tb_log (temperature, humidity, created_at) 
                   VALUES ('$temp', '$hum', '$date')";
    
    if ($conn->query($sql_insert) === TRUE) {
        echo json_encode(["status" => "success", "message" => "Data saved"]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
}

// 2. ดึงสถานะปั๊ม
elseif ($action == 'get_pump_status') {
    $sql_select = "SELECT pump_status FROM tb_control WHERE id = 1 LIMIT 1";
    $result = $conn->query($sql_select);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "pump_status" => intval($row['pump_status'])
        ]);
    } else {
        echo json_encode([
            "status" => "success",
            "pump_status" => 0
        ]);
    }
}

// 3. อัปเดตสถานะปั๊ม (สำหรับเว็บไซต์หรือแอพควบคุม)
elseif ($action == 'update_pump') {
    $pump_status = isset($_GET['status']) ? intval($_GET['status']) : 0;
    $updated_at = date("Y-m-d H:i:s");
    
    $sql_update = "UPDATE tb_control SET pump_status = '$pump_status', 
                   updated_at = '$updated_at' WHERE id = 1";
    
    if ($conn->query($sql_update) === TRUE) {
        echo json_encode(["status" => "success", "message" => "Pump status updated"]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
}

// 4. ดึงข้อมูล log ล่าสุด
elseif ($action == 'get_latest_log') {
    $sql = "SELECT * FROM tb_log ORDER BY id DESC LIMIT 10";
    $result = $conn->query($sql);
    
    $logs = [];
    while($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    
    echo json_encode(["status" => "success", "data" => $logs]);
}

else {
    echo json_encode(["status" => "error", "message" => "Invalid action"]);
}

$conn->close();
?>