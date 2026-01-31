<?php
$host = 'localhost';
$dbname = 'smart_farm';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// จัดการ AJAX Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    if ($action === 'setPumpStatus') {
        // บันทึกสถานะปั๊ม
        $pump_status = $input['pump_status'];
        $stmt = $pdo->prepare("UPDATE tb_control SET pump_status = ?, updated_at = NOW() WHERE id = 1");
        $stmt->execute([$pump_status]);
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'saveSchedule') {
        // บันทึกตารางเวลา
        $start_time = $input['start_time'];
        $end_time = $input['end_time'];
        
        $stmt = $pdo->prepare("UPDATE tb_control SET start_time = ?, end_time = ?, updated_at = NOW() WHERE id = 1");
        $stmt->execute([$start_time, $end_time]);
        
        echo json_encode(['success' => true]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];
    
    if ($action === 'getSensorData') {
        // ดึงค่า sensor ล่าสุด (ที่มีข้อมูล)
        $stmt = $pdo->query("SELECT temperature, humidity, ph, ec FROM tb_log WHERE temperature IS NOT NULL AND humidity IS NOT NULL ORDER BY id DESC LIMIT 1");
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            echo json_encode([
                'success' => true,
                'temperature' => number_format($data['temperature'], 1),
                'humidity' => number_format($data['humidity'], 1),
                'ph' => number_format($data['ph'], 1),
                'ec' => number_format($data['ec'], 2)
            ]);
        } else {
            // ถ้าไม่มีข้อมูล ให้ส่งค่าเริ่มต้น
            echo json_encode([
                'success' => true,
                'temperature' => '25.0',
                'humidity' => '60.0',
                'ph' => '6.5',
                'ec' => '1.00'
            ]);
        }
        exit;
    }
    
    if ($action === 'getControlSettings') {
        // ดึงการตั้งค่าควบคุม
        $stmt = $pdo->query("SELECT pump_status, start_time, end_time FROM tb_control WHERE id = 1");
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            echo json_encode([
                'success' => true,
                'pump_status' => (int)$data['pump_status'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time']
            ]);
        } else {
            // ถ้าไม่มีข้อมูล ให้สร้างค่าเริ่มต้น
            $pdo->exec("INSERT INTO tb_control (id, pump_status, start_time, end_time, created_at) VALUES (1, 0, '06:00:00', '18:00:00', NOW())");
            echo json_encode([
                'success' => true,
                'pump_status' => 0,
                'start_time' => '06:00:00',
                'end_time' => '18:00:00'
            ]);
        }
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solar Smart Farm 🐰</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e0f7e9 0%, #e3f2fd 50%, #fce4ec 100%);
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        .bunny-decoration {
            position: fixed;
            font-size: 60px;
            animation: bounce 2s infinite;
            z-index: 1;
        }

        .bunny1 { top: 20px; left: 20px; animation-delay: 0s; }
        .bunny2 { top: 20px; right: 20px; animation-delay: 0.5s; }
        .carrot1 { bottom: 20px; left: 80px; font-size: 50px; animation-delay: 1s; }
        .plant1 { bottom: 20px; right: 80px; font-size: 50px; animation-delay: 1.5s; }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .header::before {
            content: '🐰';
            position: absolute;
            font-size: 150px;
            opacity: 0.1;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        h1 {
            font-size: 3em;
            background: linear-gradient(90deg, #2e7d32, #1976d2, #c2185b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            position: relative;
        }

        .subtitle {
            color: #666;
            font-size: 1.2em;
            margin-bottom: 10px;
        }

        .current-time {
            font-size: 1.8em;
            color: #1976d2;
            font-weight: bold;
        }

        .sensor-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .sensor-card {
            background: white;
            border-radius: 25px;
            padding: 30px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            position: relative;
        }

        .sensor-card:hover {
            transform: scale(1.05);
        }

        .sensor-card.temp { border: 4px solid #ffcc80; }
        .sensor-card.humidity { border: 4px solid #81d4fa; }
        .sensor-card.ph { border: 4px solid #ce93d8; }
        .sensor-card.ec { border: 4px solid #a5d6a7; }

        .sensor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .sensor-icon {
            font-size: 2em;
        }

        .sensor-title {
            color: #666;
            font-weight: bold;
            font-size: 1.1em;
            margin-bottom: 10px;
        }

        .sensor-value {
            font-size: 2.5em;
            font-weight: bold;
            transition: all 0.3s;
        }

        .sensor-card.temp .sensor-value { color: #f57c00; }
        .sensor-card.humidity .sensor-value { color: #0288d1; }
        .sensor-card.ph .sensor-value { color: #8e24aa; }
        .sensor-card.ec .sensor-value { color: #43a047; }

        .control-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .control-panel {
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }

        .control-panel.pump { 
            border: 4px solid #81d4fa;
            background: linear-gradient(135deg, #ffffff 0%, #e3f2fd 100%);
        }

        .control-panel.timer { 
            border: 4px solid #f8bbd0;
            background: linear-gradient(135deg, #ffffff 0%, #fce4ec 100%);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .panel-title {
            font-size: 1.5em;
            font-weight: bold;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pump-button {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            font-size: 1.5em;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            color: white;
            margin: 0 auto 20px;
            display: block;
            position: relative;
        }

        .pump-button.on {
            background: linear-gradient(135deg, #66bb6a, #43a047);
            box-shadow: 0 8px 20px rgba(76, 175, 80, 0.4);
            transform: scale(1.1);
        }

        .pump-button.off {
            background: linear-gradient(135deg, #bdbdbd, #9e9e9e);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .pump-button:hover:not(:disabled) {
            transform: scale(1.2);
        }

        .pump-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .status-box {
            background: white;
            border-radius: 15px;
            padding: 15px;
            text-align: center;
            border: 2px solid #81d4fa;
        }

        .status-box p {
            font-size: 1.2em;
            font-weight: bold;
        }

        .status-on { color: #43a047; }
        .status-off { color: #757575; }
        .status-auto { color: #f57c00; }

        .timer-input {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border: 2px solid #f8bbd0;
        }

        .timer-input label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
            font-size: 1.1em;
        }

        .timer-input input {
            width: 100%;
            padding: 15px;
            border: 2px solid #f8bbd0;
            border-radius: 12px;
            font-size: 1.2em;
            font-weight: bold;
        }

        .save-button {
            width: 100%;
            padding: 20px;
            border-radius: 15px;
            border: none;
            font-size: 1.3em;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            color: white;
            background: linear-gradient(90deg, #ec407a, #ab47bc);
            box-shadow: 0 8px 20px rgba(236, 64, 122, 0.4);
        }

        .save-button:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 24px rgba(236, 64, 122, 0.6);
        }

        .save-button:active {
            transform: scale(0.98);
        }

        .save-button.saved {
            background: linear-gradient(90deg, #66bb6a, #43a047);
        }

        .timer-status {
            margin-top: 20px;
            background: #fce4ec;
            border: 2px solid #f8bbd0;
            border-radius: 15px;
            padding: 15px;
            text-align: center;
        }

        .timer-status p {
            color: #c2185b;
            font-weight: bold;
            font-size: 1.1em;
            margin: 5px 0;
        }

        .timer-status .schedule-info {
            color: #666;
            font-size: 0.95em;
            margin-top: 10px;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            color: #666;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .updating {
            animation: pulse 0.5s ease-in-out;
        }

        @media (max-width: 768px) {
            h1 { font-size: 2em; }
            .control-grid { grid-template-columns: 1fr; }
            .sensor-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- Bunny Decorations -->
    <div class="bunny-decoration bunny1">🐰</div>
    <div class="bunny-decoration bunny2">🐇</div>
    <div class="bunny-decoration carrot1">🥕</div>
    <div class="bunny-decoration plant1">🌱</div>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>Solar Smart Farm</h1>
            <p class="subtitle">🌞 ระบบฟาร์มอัจฉริยะพลังงานแสงอาทิตย์ 🐇</p>
            <p class="current-time" id="currentTime"></p>
        </div>

        <!-- Sensor Cards -->
        <div class="sensor-grid">
            <div class="sensor-card temp">
                <div class="sensor-header">
                    <div class="sensor-icon">🌡️</div>
                </div>
                <div class="sensor-title">อุณหภูมิ</div>
                <div class="sensor-value" id="tempValue">-- °C</div>
            </div>

            <div class="sensor-card humidity">
                <div class="sensor-header">
                    <div class="sensor-icon">💧</div>
                </div>
                <div class="sensor-title">ความชื้น</div>
                <div class="sensor-value" id="humidityValue">-- %</div>
            </div>

            <div class="sensor-card ph">
                <div class="sensor-header">
                    <div class="sensor-icon">🧪</div>
                </div>
                <div class="sensor-title">ค่า pH</div>
                <div class="sensor-value" id="phValue">--</div>
            </div>

            <div class="sensor-card ec">
                <div class="sensor-header">
                    <div class="sensor-icon">⚡</div>
                </div>
                <div class="sensor-title">ค่า EC</div>
                <div class="sensor-value" id="ecValue">-- mS/cm</div>
            </div>
        </div>

        <!-- Control Panels -->
        <div class="control-grid">
            <!-- Pump Control -->
            <div class="control-panel pump">
                <div class="panel-header">
                    <div class="panel-title">
                        <span>⚡</span> ควบคุมปั๊มน้ำ
                    </div>
                    <div class="sensor-icon">💦</div>
                </div>

                <button 
                    id="pumpButton"
                    class="pump-button off"
                    onclick="togglePump()"
                >
                    😴 OFF
                </button>

                <div class="status-box">
                    <p>
                        สถานะ: 
                        <span id="pumpStatus" class="status-off">😴 ปิดอยู่</span>
                    </p>
                </div>
            </div>

            <!-- Timer Control -->
            <div class="control-panel timer">
                <div class="panel-header">
                    <div class="panel-title">
                        <span>⏰</span> ตั้งเวลารดน้ำอัตโนมัติ
                    </div>
                    <div class="sensor-icon">⏰</div>
                </div>

                <div class="timer-input">
                    <label>
                        <span>🌞</span> เวลาเริ่มต้น
                    </label>
                    <input type="time" id="startTime" value="06:00">
                </div>

                <div class="timer-input">
                    <label>
                        <span>🌙</span> เวลาสิ้นสุด
                    </label>
                    <input type="time" id="endTime" value="18:00">
                </div>

                <button 
                    id="saveButton"
                    class="save-button"
                    onclick="saveSchedule()"
                >
                    💾 บันทึกตารางเวลา
                </button>

                <div class="timer-status">
                    <p id="scheduleStatus">⏰ ระบบจะรดน้ำอัตโนมัติตามเวลาที่กำหนด</p>
                    <p class="schedule-info" id="scheduleInfo">กำหนดเวลา: 06:00 - 18:00 น.</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>🌱 Powered by Solar Energy 🌞 | Made with 💚 for Bunny Farm 🐰</p>
        </div>
    </div>

    <script>
        // State management
        let state = {
            pumpStatus: false,
            startTime: '06:00',
            endTime: '18:00',
            isInSchedule: false,
            lastCheckMinute: -1
        };

        // Update current time
        function updateCurrentTime() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            document.getElementById('currentTime').textContent = timeStr + ' น.';
        }

        // Fetch sensor values from database
        async function updateSensorValues() {
            try {
                const response = await fetch('?action=getSensorData');
                const data = await response.json();
                
                if (data.success) {
                    const elements = ['tempValue', 'humidityValue', 'phValue', 'ecValue'];
                    elements.forEach(id => {
                        const el = document.getElementById(id);
                        el.classList.add('updating');
                        setTimeout(() => el.classList.remove('updating'), 500);
                    });

                    document.getElementById('tempValue').textContent = data.temperature + '°C';
                    document.getElementById('humidityValue').textContent = data.humidity + '%';
                    document.getElementById('phValue').textContent = data.ph;
                    document.getElementById('ecValue').textContent = data.ec + ' mS/cm';
                }
            } catch (error) {
                console.error('Error fetching sensor data:', error);
            }
        }

        // Fetch control settings from database
        async function loadControlSettings() {
            try {
                const response = await fetch('?action=getControlSettings');
                const data = await response.json();
                
                if (data.success) {
                    state.pumpStatus = data.pump_status === 1;
                    state.startTime = data.start_time.substring(0, 5);
                    state.endTime = data.end_time.substring(0, 5);
                    
                    document.getElementById('startTime').value = state.startTime;
                    document.getElementById('endTime').value = state.endTime;
                    
                    updatePumpUI();
                    updateScheduleInfo();
                }
            } catch (error) {
                console.error('Error loading control settings:', error);
            }
        }

        // Save schedule to database
        async function saveSchedule() {
            const startTime = document.getElementById('startTime').value;
            const endTime = document.getElementById('endTime').value;
            
            if (!startTime || !endTime) {
                alert('⚠️ กรุณากรอกเวลาให้ครบถ้วน');
                return;
            }

            try {
                const response = await fetch('', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'saveSchedule',
                        start_time: startTime,
                        end_time: endTime
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    state.startTime = startTime;
                    state.endTime = endTime;
                    
                    // แสดงว่าบันทึกสำเร็จ
                    const button = document.getElementById('saveButton');
                    button.textContent = '✅ บันทึกสำเร็จ!';
                    button.classList.add('saved');
                    
                    setTimeout(() => {
                        button.textContent = '💾 บันทึกตารางเวลา';
                        button.classList.remove('saved');
                    }, 2000);
                    
                    updateScheduleInfo();
                    console.log(`✅ บันทึกตารางเวลา: ${startTime} - ${endTime}`);
                } else {
                    alert('❌ เกิดข้อผิดพลาดในการบันทึก');
                }
            } catch (error) {
                console.error('Error saving schedule:', error);
                alert('❌ เกิดข้อผิดพลาดในการเชื่อมต่อ');
            }
        }

        // Toggle pump manually
        async function togglePump() {
            // ถ้าอยู่ในช่วงเวลาอัตโนมัติ แจ้งเตือน
            if (state.isInSchedule) {
                alert('⚠️ ขณะนี้อยู่ในช่วงเวลารดน้ำอัตโนมัติ\nระบบจะควบคุมปั๊มอัตโนมัติจนถึง ' + state.endTime + ' น.');
                return;
            }
            
            const newStatus = !state.pumpStatus;
            
            try {
                const response = await fetch('', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'setPumpStatus',
                        pump_status: newStatus ? 1 : 0
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    state.pumpStatus = newStatus;
                    updatePumpUI();
                    console.log(`🔧 ควบคุมปั๊มด้วยตนเอง: ${newStatus ? 'เปิด' : 'ปิด'}`);
                } else {
                    alert('❌ เกิดข้อผิดพลาดในการควบคุมปั๊ม');
                }
            } catch (error) {
                console.error('Error toggling pump:', error);
                alert('❌ เกิดข้อผิดพลาดในการเชื่อมต่อ');
            }
        }

        // Update pump UI
        function updatePumpUI() {
            const button = document.getElementById('pumpButton');
            const status = document.getElementById('pumpStatus');
            
            if (state.pumpStatus) {
                button.className = 'pump-button on';
                button.innerHTML = '🐰 ON<div style="position: absolute; top: -10px; right: -10px; font-size: 50px;">💧</div>';
                
                if (state.isInSchedule) {
                    status.className = 'status-auto';
                    status.textContent = '⏰ กำลังรดน้ำอัตโนมัติ';
                } else {
                    status.className = 'status-on';
                    status.textContent = '🐰 กำลังรดน้ำ (ควบคุมด้วยตนเอง)';
                }
            } else {
                button.className = 'pump-button off';
                button.innerHTML = '😴 OFF';
                status.className = 'status-off';
                status.textContent = '😴 ปิดอยู่';
            }

            // ถ้าอยู่ในช่วงเวลาอัตโนมัติ ให้ปิดปุ่มไว้
            if (state.isInSchedule) {
                button.disabled = true;
                button.style.opacity = '0.6';
                button.style.cursor = 'not-allowed';
            } else {
                button.disabled = false;
                button.style.opacity = '1';
                button.style.cursor = 'pointer';
            }
        }

        // Update schedule info display
        function updateScheduleInfo() {
            const scheduleInfo = document.getElementById('scheduleInfo');
            const scheduleStatus = document.getElementById('scheduleStatus');
            
            scheduleInfo.textContent = `กำหนดเวลา: ${state.startTime} - ${state.endTime} น.`;
            
            if (state.isInSchedule) {
                scheduleStatus.textContent = '⏰ กำลังรดน้ำอัตโนมัติตามตารางเวลา';
            } else {
                scheduleStatus.textContent = '⏰ ระบบจะรดน้ำอัตโนมัติตามเวลาที่กำหนด';
            }
        }

        // Check and auto control pump based on schedule
        async function checkAutoSchedule() {
            const now = new Date();
            const currentTime = now.toTimeString().slice(0, 5);
            const currentMinute = now.getMinutes();
            
            // เช็คว่าอยู่ในช่วงเวลาที่กำหนดหรือไม่
            const wasInSchedule = state.isInSchedule;
            state.isInSchedule = (currentTime >= state.startTime && currentTime < state.endTime);
            
            // ป้องกันการเรียก API ซ้ำในนาทีเดียวกัน
            if (state.lastCheckMinute === currentMinute && wasInSchedule === state.isInSchedule) {
                return;
            }
            
            state.lastCheckMinute = currentMinute;
            
            // ถ้าสถานะเปลี่ยน (เข้าหรือออกจากช่วงเวลา)
            if (wasInSchedule !== state.isInSchedule) {
                const shouldTurnOn = state.isInSchedule;
                
                try {
                    const response = await fetch('', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'setPumpStatus',
                            pump_status: shouldTurnOn ? 1 : 0
                        })
                    });
                    
                    const data = await response.json();
                    if (data.success) {
                        state.pumpStatus = shouldTurnOn;
                        console.log(`⏰ ระบบอัตโนมัติ: ${shouldTurnOn ? 'เปิด' : 'ปิด'}ปั๊มเวลา ${currentTime} น.`);
                    }
                } catch (error) {
                    console.error('Error in auto schedule:', error);
                }
            }
            
            updatePumpUI();
            updateScheduleInfo();
        }

        // Initialize
        updateCurrentTime();
        loadControlSettings();
        updateSensorValues();

        // Set intervals
        setInterval(updateCurrentTime, 1000);
        setInterval(updateSensorValues, 3000);
        setInterval(checkAutoSchedule, 1000); // เช็คทุกวินาที
        setInterval(loadControlSettings, 10000); // Sync ทุก 10 วินาที
    </script>
</body>
</html>