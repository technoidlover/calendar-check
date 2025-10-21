<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Sắp Xếp Lịch Làm Việc</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 30px;
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 32px;
        }

        .section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 20px;
            color: #667eea;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .employee-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
            margin-bottom: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #555;
            font-size: 14px;
        }

        input[type="text"],
        input[type="number"] {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus,
        input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-add {
            background: #28a745;
            color: white;
        }

        .btn-add:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .btn-remove {
            background: #dc3545;
            color: white;
        }

        .btn-remove:hover {
            background: #c82333;
        }

        .btn-generate {
            background: #667eea;
            color: white;
            font-size: 18px;
            padding: 15px 40px;
            display: block;
            margin: 20px auto;
        }

        .btn-generate:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-generate:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .employee-list {
            display: grid;
            gap: 10px;
        }

        .employee-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .loading {
            text-align: center;
            padding: 40px;
            display: none;
        }

        .loading.show {
            display: block;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .schedule-result {
            display: none;
        }

        .schedule-result.show {
            display: block;
        }

        .calendar {
            overflow-x: auto;
        }

        .calendar-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 13px;
        }

        .calendar-table th,
        .calendar-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }

        .calendar-table th {
            background: #667eea;
            color: white;
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        .calendar-table td {
            background: white;
        }

        .shift-morning {
            background: #fff3cd !important;
        }

        .shift-afternoon {
            background: #d1ecf1 !important;
        }

        .shift-night {
            background: #f8d7da !important;
        }

        .day-off {
            background: #d4edda !important;
            font-weight: 600;
        }

        .summary {
            margin-top: 20px;
            padding: 20px;
            background: #e9ecef;
            border-radius: 8px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #ddd;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            display: none;
        }

        .error.show {
            display: block;
        }

        .month-selector {
            display: flex;
            gap: 15px;
            align-items: end;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗓️ Hệ Thống Sắp Xếp Lịch Làm Việc</h1>

        <div class="section">
            <h2 class="section-title">Thông Tin Tháng</h2>
            <div class="month-selector">
                <div class="form-group">
                    <label>Tháng</label>
                    <input type="number" id="month" min="1" max="12" value="<?php echo date('m'); ?>">
                </div>
                <div class="form-group">
                    <label>Năm</label>
                    <input type="number" id="year" min="2024" max="2030" value="<?php echo date('Y'); ?>">
                </div>
                <div class="form-group">
                    <label>Số ngày trong tháng</label>
                    <input type="number" id="daysInMonth" min="28" max="31" value="30">
                </div>
            </div>
        </div>

        <div class="section">
            <h2 class="section-title">Danh Sách Nhân Viên</h2>
            <div id="employeeList" class="employee-list">
                <div class="employee-item employee-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tên Nhân Viên *</label>
                            <input type="text" class="emp-name" placeholder="Ví dụ: Nguyễn Văn A" required>
                        </div>
                        <div class="form-group">
                            <label>Số Buổi Trực Trưa *</label>
                            <input type="number" class="emp-afternoon" min="0" value="0" required>
                        </div>
                        <div class="form-group">
                            <label>Số Buổi Trực Tối *</label>
                            <input type="number" class="emp-night" min="0" value="0" required>
                        </div>
                        <button class="btn btn-remove" onclick="removeEmployee(this)">Xóa</button>
                    </div>
                    <div style="color: #666; font-size: 13px; margin-top: 5px;">
                        <strong>Tổng buổi trực:</strong> <span class="total-shifts">0</span> buổi
                        (Trưa: <span class="afternoon-count">0</span>, Tối: <span class="night-count">0</span>)
                    </div>
                </div>
            </div>
            <button class="btn btn-add" onclick="addEmployee()">➕ Thêm Nhân Viên</button>
            <button class="btn btn-add" onclick="loadSampleData()" style="background: #17a2b8; margin-left: 10px;">
                📋 Tải Dữ Liệu Mẫu
            </button>
        </div>

        <button class="btn btn-generate" onclick="generateSchedule()">
            🚀 Tạo Lịch Làm Việc
        </button>

        <div class="loading" id="loading">
            <div class="spinner"></div>
            <p>Đang sắp xếp lịch làm việc với AI Gemini...</p>
        </div>

        <div class="error" id="error"></div>

        <div class="schedule-result" id="scheduleResult">
            <div class="section">
                <h2 class="section-title">Lịch Làm Việc</h2>
                <div class="calendar" id="calendar"></div>
            </div>

            <div class="section">
                <h2 class="section-title">Thống Kê</h2>
                <div class="summary" id="summary"></div>
            </div>
        </div>
    </div>

    <script>
        // Cập nhật tổng số buổi trực
        function updateShiftCount(element) {
            const parent = element.closest('.employee-item');
            const afternoon = parseInt(parent.querySelector('.emp-afternoon').value) || 0;
            const night = parseInt(parent.querySelector('.emp-night').value) || 0;
            const total = afternoon + night;
            
            parent.querySelector('.total-shifts').textContent = total;
            parent.querySelector('.afternoon-count').textContent = afternoon;
            parent.querySelector('.night-count').textContent = night;
        }

        // Thêm nhân viên
        function addEmployee() {
            const template = document.querySelector('.employee-item').cloneNode(true);
            template.querySelector('.emp-name').value = '';
            template.querySelector('.emp-afternoon').value = '0';
            template.querySelector('.emp-night').value = '0';
            updateShiftCount(template.querySelector('.emp-afternoon'));
            document.getElementById('employeeList').appendChild(template);
        }

        // Tải dữ liệu mẫu
        function loadSampleData() {
            // Xóa tất cả nhân viên hiện tại
            const list = document.getElementById('employeeList');
            list.innerHTML = '';
            
            // Lấy số ngày trong tháng
            const daysInMonth = parseInt(document.getElementById('daysInMonth').value);
            
            // Dữ liệu mẫu phù hợp với số ngày
            const sampleEmployees = [
                { name: 'Nguyễn Văn A', afternoon: 6, night: 8 },
                { name: 'Trần Thị B', afternoon: 5, night: 7 },
                { name: 'Lê Văn C', afternoon: 7, night: 6 },
                { name: 'Phạm Thị D', afternoon: 4, night: 9 }
            ];
            
            // Tạo form cho từng nhân viên mẫu
            sampleEmployees.forEach(emp => {
                const template = `
                    <div class="employee-item employee-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Tên Nhân Viên *</label>
                                <input type="text" class="emp-name" placeholder="Ví dụ: Nguyễn Văn A" value="${emp.name}" required>
                            </div>
                            <div class="form-group">
                                <label>Số Buổi Trực Trưa *</label>
                                <input type="number" class="emp-afternoon" min="0" value="${emp.afternoon}" required>
                            </div>
                            <div class="form-group">
                                <label>Số Buổi Trực Tối *</label>
                                <input type="number" class="emp-night" min="0" value="${emp.night}" required>
                            </div>
                            <button class="btn btn-remove" onclick="removeEmployee(this)">Xóa</button>
                        </div>
                        <div style="color: #666; font-size: 13px; margin-top: 5px;">
                            <strong>Tổng buổi trực:</strong> <span class="total-shifts">${emp.afternoon + emp.night}</span> buổi
                            (Trưa: <span class="afternoon-count">${emp.afternoon}</span>, Tối: <span class="night-count">${emp.night}</span>)
                        </div>
                    </div>
                `;
                list.insertAdjacentHTML('beforeend', template);
            });
            
            alert('✅ Đã tải dữ liệu mẫu 4 nhân viên!\n\n- Nguyễn Văn A: 6 trưa + 8 tối\n- Trần Thị B: 5 trưa + 7 tối\n- Lê Văn C: 7 trưa + 6 tối\n- Phạm Thị D: 4 trưa + 9 tối');
        }

        // Xóa nhân viên
        function removeEmployee(button) {
            const list = document.getElementById('employeeList');
            if (list.children.length > 1) {
                button.closest('.employee-item').remove();
            } else {
                alert('Phải có ít nhất 1 nhân viên!');
            }
        }

        // Lắng nghe sự kiện thay đổi số buổi trực
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('emp-afternoon') || e.target.classList.contains('emp-night')) {
                updateShiftCount(e.target);
            }
        });

        // Tạo lịch làm việc
        async function generateSchedule() {
            const employees = [];
            const items = document.querySelectorAll('.employee-item');
            
            // Validate và thu thập dữ liệu
            for (let item of items) {
                const name = item.querySelector('.emp-name').value.trim();
                const afternoon = parseInt(item.querySelector('.emp-afternoon').value) || 0;
                const night = parseInt(item.querySelector('.emp-night').value) || 0;
                
                if (!name) {
                    showError('Vui lòng nhập tên cho tất cả nhân viên!');
                    return;
                }
                
                if (afternoon + night === 0) {
                    showError(`Nhân viên "${name}" phải có ít nhất 1 buổi trực!`);
                    return;
                }
                
                employees.push({
                    name: name,
                    afternoonShifts: afternoon,
                    nightShifts: night,
                    totalShifts: afternoon + night
                });
            }
            
            if (employees.length < 2) {
                showError('Cần ít nhất 2 nhân viên để sắp xếp lịch!');
                return;
            }

            const month = parseInt(document.getElementById('month').value);
            const year = parseInt(document.getElementById('year').value);
            const daysInMonth = parseInt(document.getElementById('daysInMonth').value);

            // Hiển thị loading
            document.getElementById('loading').classList.add('show');
            document.getElementById('scheduleResult').classList.remove('show');
            document.getElementById('error').classList.remove('show');
            
            try {
                const response = await fetch('generate_schedule.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        employees: employees,
                        month: month,
                        year: year,
                        daysInMonth: daysInMonth
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    displaySchedule(data.schedule, data.summary, employees);
                } else {
                    showError(data.error || 'Có lỗi xảy ra khi tạo lịch!');
                }
            } catch (error) {
                showError('Lỗi kết nối: ' + error.message);
            } finally {
                document.getElementById('loading').classList.remove('show');
            }
        }

        // Hiển thị lịch làm việc
        function displaySchedule(schedule, summary, employees) {
            const calendarDiv = document.getElementById('calendar');
            const summaryDiv = document.getElementById('summary');
            
            // Tạo bảng lịch
            let html = '<table class="calendar-table"><thead><tr><th>Ngày</th>';
            employees.forEach(emp => {
                html += `<th>${emp.name}</th>`;
            });
            html += '</tr></thead><tbody>';
            
            for (let day in schedule) {
                html += `<tr><td><strong>${day}</strong></td>`;
                
                employees.forEach(emp => {
                    const shifts = schedule[day][emp.name] || [];
                    let cellClass = '';
                    let cellContent = '';
                    
                    if (shifts.includes('OFF')) {
                        cellClass = 'day-off';
                        cellContent = 'Nghỉ';
                    } else if (shifts.length > 0) {
                        const shiftNames = shifts.map(s => {
                            if (s === 'morning') return 'Sáng';
                            if (s === 'afternoon') return 'Trưa';
                            if (s === 'night') return 'Tối';
                            return s;
                        });
                        cellContent = shiftNames.join(', ');
                        
                        if (shifts.includes('morning')) cellClass = 'shift-morning';
                        if (shifts.includes('afternoon')) cellClass = 'shift-afternoon';
                        if (shifts.includes('night')) cellClass = 'shift-night';
                    }
                    
                    html += `<td class="${cellClass}">${cellContent}</td>`;
                });
                
                html += '</tr>';
            }
            
            html += '</tbody></table>';
            calendarDiv.innerHTML = html;
            
            // Hiển thị thống kê
            let summaryHtml = '';
            for (let empName in summary) {
                const stat = summary[empName];
                summaryHtml += `
                    <div class="summary-item">
                        <strong>${empName}:</strong>
                        <span>
                            Trưa: ${stat.afternoonCount || 0} | 
                            Tối: ${stat.nightCount || 0} | 
                            Tổng: ${(stat.afternoonCount || 0) + (stat.nightCount || 0)} buổi | 
                            Nghỉ: ${stat.daysOff || 0} ngày
                        </span>
                    </div>
                `;
            }
            summaryDiv.innerHTML = summaryHtml;
            
            document.getElementById('scheduleResult').classList.add('show');
        }

        // Hiển thị lỗi
        function showError(message) {
            const errorDiv = document.getElementById('error');
            errorDiv.textContent = message;
            errorDiv.classList.add('show');
            setTimeout(() => {
                errorDiv.classList.remove('show');
            }, 5000);
        }

        // Cập nhật số ngày trong tháng tự động
        document.getElementById('month').addEventListener('change', updateDaysInMonth);
        document.getElementById('year').addEventListener('change', updateDaysInMonth);

        function updateDaysInMonth() {
            const month = parseInt(document.getElementById('month').value);
            const year = parseInt(document.getElementById('year').value);
            const days = new Date(year, month, 0).getDate();
            document.getElementById('daysInMonth').value = days;
        }

        // Khởi tạo
        updateDaysInMonth();
        updateShiftCount(document.querySelector('.emp-afternoon'));
    </script>
</body>
</html>
