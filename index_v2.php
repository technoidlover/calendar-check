<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Sắp Xếp Lịch Làm Việc - Phiên Bản 2</title>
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
            max-width: 100%;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 30px;
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
            font-size: 28px;
        }

        .controls {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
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

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-info:hover {
            background: #138496;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .month-info {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .month-info input {
            padding: 8px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .employee-input {
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .employee-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr auto;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }

        .employee-row input {
            padding: 8px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .employee-row label {
            font-size: 12px;
            color: #666;
            font-weight: 600;
        }

        .schedule-table-wrapper {
            overflow-x: auto;
            margin-top: 20px;
        }

        .schedule-table {
            border-collapse: collapse;
            font-size: 11px;
            min-width: 100%;
            background: white;
        }

        .schedule-table th,
        .schedule-table td {
            border: 1px solid #ddd;
            padding: 5px;
            text-align: center;
            min-width: 30px;
        }

        .schedule-table th {
            background: #667eea;
            color: white;
            font-weight: 600;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .schedule-table th.employee-header {
            background: #764ba2;
            position: sticky;
            left: 0;
            z-index: 11;
        }

        .schedule-table td.employee-name {
            background: #f8f9fa;
            font-weight: 600;
            position: sticky;
            left: 0;
            z-index: 5;
        }

        .schedule-table .day-header {
            background: #667eea;
            font-weight: 700;
            font-size: 12px;
        }

        .schedule-table .shift-header {
            background: #8b9dc3;
            font-size: 10px;
        }

        .schedule-table .weekend {
            background: #ffe4e4;
        }

        .schedule-table .saturday {
            background: #fff3cd;
        }

        .schedule-table .sunday {
            background: #ffdbdb;
        }

        .shift-cell {
            cursor: pointer;
            user-select: none;
            transition: all 0.2s;
            position: relative;
        }

        .shift-cell:hover {
            background: #e3f2fd !important;
            transform: scale(1.05);
        }

        .shift-cell.selected {
            background: #4CAF50 !important;
            color: white;
            font-weight: bold;
        }

        .shift-cell.selected::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 16px;
        }

        .shift-cell.off-day {
            background: #ffebee !important;
            color: #999;
        }

        .shift-cell.locked {
            background: #90caf9 !important;
            border: 2px solid #1976d2 !important;
        }

        .stats-row td {
            background: #e9ecef;
            font-weight: 600;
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

        .legend {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .legend-box {
            width: 20px;
            height: 20px;
            border: 1px solid #ddd;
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
    </style>
</head>
<body>
    <div class="container">
        <h1>🗓️ Hệ Thống Sắp Xếp Lịch Làm Việc v2.0</h1>

        <div class="controls">
            <div class="month-info">
                <label>Tháng:</label>
                <input type="number" id="month" min="1" max="12" value="<?php echo date('m'); ?>">
                <label>Năm:</label>
                <input type="number" id="year" min="2024" max="2030" value="<?php echo date('Y'); ?>">
                <label>Số ngày:</label>
                <input type="number" id="daysInMonth" min="28" max="31" value="31">
            </div>
            
            <button class="btn btn-info" onclick="loadFromCSV()">📂 Import CSV</button>
            <button class="btn btn-success" onclick="exportToCSV()">💾 Export CSV</button>
            <button class="btn btn-primary" onclick="generateSchedule()">🚀 Tạo Lịch Tự Động</button>
            <button class="btn btn-danger" onclick="clearSchedule()">🗑️ Xóa Lịch</button>
            
            <input type="file" id="csvFile" accept=".csv" style="display: none;" onchange="handleCSVUpload(event)">
        </div>

        <div class="employee-input">
            <h3 style="margin-bottom: 15px;">👥 Danh Sách Nhân Viên</h3>
            <div style="background: #d4edda; padding: 12px; border-radius: 5px; margin-bottom: 10px; font-size: 13px; border-left: 4px solid #28a745;">
                <strong>📋 Quy tắc nhập liệu:</strong><br>
                • <strong>Total</strong> = Số NGÀY làm việc thực tế trong tháng (BẮT BUỘC giữ nguyên)<br>
                • <strong>Night</strong> = Số NGÀY trực ca Tối (phần còn lại là ca Trưa)<br>
                • <strong>Sat/Sun</strong> = Số ngày cuối tuần trực (nằm TRONG Night, Sat+Sun &lt; 4)<br>
                <hr style="margin: 8px 0;">
                <strong>⚠️ Lưu ý đặc biệt:</strong><br>
                • <strong>Thứ 7/CN:</strong> Chỉ 2 người, mỗi người trực CẢ TRƯA và TỐI<br>
                • <strong>Ngày thường:</strong> Tối đa 4 người (2 trực Trưa + 2 trực Tối)
            </div>
            <div id="employeeList">
                <div class="employee-row">
                    <div><label>Tên</label></div>
                    <div><label>Total (ngày)</label></div>
                    <div><label>Night (ngày)</label></div>
                    <div><label>Sat</label></div>
                    <div><label>Sun</label></div>
                    <div><label>Afternoon (tự tính)</label></div>
                    <div></div>
                </div>
            </div>
            <button class="btn btn-success" onclick="addEmployee()" style="margin-top: 10px;">➕ Thêm Nhân Viên</button>
            <button class="btn btn-info" onclick="loadSampleData()" style="margin-top: 10px; margin-left: 10px;">📋 Tải Dữ Liệu Mẫu</button>
        </div>

        <div class="legend">
            <div class="legend-item">
                <div class="legend-box" style="background: #4CAF50;"></div>
                <span>Đã chọn/Trực</span>
            </div>
            <div class="legend-item">
                <div class="legend-box" style="background: #90caf9; border: 2px solid #1976d2;"></div>
                <span>Đã khóa (Leader fix)</span>
            </div>
            <div class="legend-item">
                <div class="legend-box" style="background: #ffebee;"></div>
                <span>Nghỉ</span>
            </div>
            <div class="legend-item">
                <div class="legend-box" style="background: #fff3cd;"></div>
                <span>Thứ 7</span>
            </div>
            <div class="legend-item">
                <div class="legend-box" style="background: #ffdbdb;"></div>
                <span>Chủ nhật</span>
            </div>
        </div>

        <div class="loading" id="loading">
            <div class="spinner"></div>
            <p>Đang sắp xếp lịch làm việc...</p>
        </div>

        <div class="error" id="error"></div>

        <div class="schedule-table-wrapper">
            <table class="schedule-table" id="scheduleTable">
                <!-- Table will be generated by JavaScript -->
            </table>
        </div>
    </div>

    <script>
        let employees = [];
        let scheduleData = {};
        let lockedCells = {}; // Format: "emp_day_shift" => true
        let daysInMonth = 31;

        // Khởi tạo
        function init() {
            updateDaysInMonth();
            addEmployee();
            generateTable();
        }

        // Cập nhật số ngày trong tháng
        function updateDaysInMonth() {
            const month = parseInt(document.getElementById('month').value);
            const year = parseInt(document.getElementById('year').value);
            const days = new Date(year, month, 0).getDate();
            document.getElementById('daysInMonth').value = days;
            daysInMonth = days;
        }

        document.getElementById('month').addEventListener('change', function() {
            updateDaysInMonth();
            generateTable();
        });
        
        document.getElementById('year').addEventListener('change', function() {
            updateDaysInMonth();
            generateTable();
        });
        
        document.getElementById('daysInMonth').addEventListener('change', function() {
            daysInMonth = parseInt(this.value);
            generateTable();
        });

        // Thêm nhân viên
        function addEmployee() {
            const empList = document.getElementById('employeeList');
            const index = employees.length;
            
            const row = document.createElement('div');
            row.className = 'employee-row';
            row.innerHTML = `
                <input type="text" placeholder="Tên nhân viên" class="emp-name" data-index="${index}">
                <input type="number" placeholder="0" min="0" class="emp-total" data-index="${index}" value="0">
                <input type="number" placeholder="0" min="0" class="emp-night" data-index="${index}" value="0">
                <input type="number" placeholder="0" min="0" class="emp-sat" data-index="${index}" value="0">
                <input type="number" placeholder="0" min="0" class="emp-sun" data-index="${index}" value="0">
                <button class="btn btn-danger" onclick="removeEmployee(${index})">Xóa</button>
            `;
            
            empList.appendChild(row);
            
            employees.push({
                name: '',
                total: 0,
                night: 0,
                sat: 0,
                sun: 0
            });
            
            // Add event listeners với validation
            row.querySelector('.emp-name').addEventListener('change', function() {
                updateEmployeeData();
            });
            
            row.querySelector('.emp-total').addEventListener('input', function() {
                validateAndUpdateTotal(index);
            });
            
            row.querySelector('.emp-night').addEventListener('input', function() {
                validateAndUpdateNight(index);
            });
            
            row.querySelector('.emp-sat').addEventListener('input', function() {
                validateWeekend(index);
            });
            
            row.querySelector('.emp-sun').addEventListener('input', function() {
                validateWeekend(index);
            });
        }

        // Validate và update total
        function validateAndUpdateTotal(index) {
            const totalInput = document.querySelector(`.emp-total[data-index="${index}"]`);
            const nightInput = document.querySelector(`.emp-night[data-index="${index}"]`);
            
            const total = parseInt(totalInput.value) || 0;
            const night = parseInt(nightInput.value) || 0;
            
            // Night không được lớn hơn Total
            if (night > total) {
                nightInput.value = total;
                alert('Số buổi Tối không được lớn hơn Total!');
            }
            
            updateEmployeeData();
        }

        // Validate và update night
        function validateAndUpdateNight(index) {
            const totalInput = document.querySelector(`.emp-total[data-index="${index}"]`);
            const nightInput = document.querySelector(`.emp-night[data-index="${index}"]`);
            const satInput = document.querySelector(`.emp-sat[data-index="${index}"]`);
            const sunInput = document.querySelector(`.emp-sun[data-index="${index}"]`);
            
            const total = parseInt(totalInput.value) || 0;
            const night = parseInt(nightInput.value) || 0;
            const sat = parseInt(satInput.value) || 0;
            const sun = parseInt(sunInput.value) || 0;
            
            // Night không được lớn hơn Total
            if (night > total) {
                nightInput.value = total;
                alert('Số buổi Tối không được lớn hơn Total!');
                return;
            }
            
            // Sat + Sun không được lớn hơn Night
            if (sat + sun > night) {
                const diff = (sat + sun) - night;
                if (sunInput === document.activeElement) {
                    sunInput.value = Math.max(0, sun - diff);
                } else {
                    satInput.value = Math.max(0, sat - diff);
                }
                alert('Tổng Thứ 7 + Chủ nhật không được lớn hơn số buổi Tối!');
            }
            
            updateEmployeeData();
        }

        // Validate weekend
        function validateWeekend(index) {
            const nightInput = document.querySelector(`.emp-night[data-index="${index}"]`);
            const satInput = document.querySelector(`.emp-sat[data-index="${index}"]`);
            const sunInput = document.querySelector(`.emp-sun[data-index="${index}"]`);
            
            const night = parseInt(nightInput.value) || 0;
            const sat = parseInt(satInput.value) || 0;
            const sun = parseInt(sunInput.value) || 0;
            
            // Sat + Sun phải <= 5
            if (sat + sun > 5) {
                if (sunInput === document.activeElement) {
                    sunInput.value = Math.max(0, 5 - sat);
                } else {
                    satInput.value = Math.max(0, 5 - sun);
                }
                alert('⚠️ Tổng Thứ 7 + Chủ nhật tối đa là 5!');
            }
            
            // Sat + Sun không được lớn hơn Night
            if (sat + sun > night) {
                const diff = (sat + sun) - night;
                if (sunInput === document.activeElement) {
                    sunInput.value = Math.max(0, sun - diff);
                } else {
                    satInput.value = Math.max(0, sat - diff);
                }
                alert('Tổng Thứ 7 + Chủ nhật không được lớn hơn số buổi Tối!');
            }
            
            updateEmployeeData();
        }

        // Xóa nhân viên
        function removeEmployee(index) {
            if (employees.length <= 1) {
                alert('Cần ít nhất 1 nhân viên!');
                return;
            }
            employees.splice(index, 1);
            updateEmployeeList();
            generateTable();
        }

        // Cập nhật danh sách nhân viên từ input
        function updateEmployeeData() {
            document.querySelectorAll('.emp-name').forEach((input, idx) => {
                if (employees[idx]) {
                    employees[idx].name = input.value.trim() || `Nhân viên ${idx + 1}`;
                }
            });
            
            document.querySelectorAll('.emp-total').forEach((input, idx) => {
                if (employees[idx]) {
                    employees[idx].total = parseInt(input.value) || 0;
                }
            });
            
            document.querySelectorAll('.emp-night').forEach((input, idx) => {
                if (employees[idx]) {
                    employees[idx].night = parseInt(input.value) || 0;
                }
            });
            
            document.querySelectorAll('.emp-sat').forEach((input, idx) => {
                if (employees[idx]) {
                    employees[idx].sat = parseInt(input.value) || 0;
                }
            });
            
            document.querySelectorAll('.emp-sun').forEach((input, idx) => {
                if (employees[idx]) {
                    employees[idx].sun = parseInt(input.value) || 0;
                }
            });
            
            generateTable();
        }

        // Cập nhật UI danh sách nhân viên
        function updateEmployeeList() {
            const empList = document.getElementById('employeeList');
            const firstRow = empList.firstElementChild;
            empList.innerHTML = '';
            empList.appendChild(firstRow);
            
            employees.forEach((emp, idx) => {
                const row = document.createElement('div');
                row.className = 'employee-row';
                row.innerHTML = `
                    <input type="text" placeholder="Tên nhân viên" class="emp-name" data-index="${idx}" value="${emp.name}">
                    <input type="number" placeholder="0" min="0" class="emp-total" data-index="${idx}" value="${emp.total}">
                    <input type="number" placeholder="0" min="0" class="emp-night" data-index="${idx}" value="${emp.night}">
                    <input type="number" placeholder="0" min="0" class="emp-sat" data-index="${idx}" value="${emp.sat}">
                    <input type="number" placeholder="0" min="0" class="emp-sun" data-index="${idx}" value="${emp.sun}">
                    <button class="btn btn-danger" onclick="removeEmployee(${idx})">Xóa</button>
                `;
                empList.appendChild(row);
                
                row.querySelector('.emp-name').addEventListener('change', updateEmployeeData);
                
                row.querySelector('.emp-total').addEventListener('input', function() {
                    validateAndUpdateTotal(idx);
                });
                
                row.querySelector('.emp-night').addEventListener('input', function() {
                    validateAndUpdateNight(idx);
                });
                
                row.querySelector('.emp-sat').addEventListener('input', function() {
                    validateWeekend(idx);
                });
                
                row.querySelector('.emp-sun').addEventListener('input', function() {
                    validateWeekend(idx);
                });
            });
        }

        // Tạo bảng lịch
        function generateTable() {
            const table = document.getElementById('scheduleTable');
            const month = parseInt(document.getElementById('month').value);
            const year = parseInt(document.getElementById('year').value);
            
            let html = '<thead><tr>';
            html += '<th class="employee-header">Nhân viên</th>';
            
            // Header ngày
            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(year, month - 1, day);
                const dayName = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'][date.getDay()];
                html += `<th colspan="3" class="day-header">${day}<br>${dayName}</th>`;
            }
            html += '<th colspan="4">Thống kê</th>';
            html += '</tr>';
            
            // Header ca
            html += '<tr><th class="employee-header">Ca</th>';
            for (let day = 1; day <= daysInMonth; day++) {
                html += '<th class="shift-header">S</th>';
                html += '<th class="shift-header">Tr</th>';
                html += '<th class="shift-header">T</th>';
            }
            html += '<th class="shift-header">Total</th>';
            html += '<th class="shift-header">Night</th>';
            html += '<th class="shift-header">Sat</th>';
            html += '<th class="shift-header">Sun</th>';
            html += '</tr></thead><tbody>';
            
            // Rows nhân viên
            employees.forEach((emp, empIdx) => {
                html += '<tr>';
                html += `<td class="employee-name">${emp.name || 'Nhân viên ' + (empIdx + 1)}</td>`;
                
                for (let day = 1; day <= daysInMonth; day++) {
                    const date = new Date(year, month - 1, day);
                    const isWeekend = date.getDay() === 0 || date.getDay() === 6;
                    const isSaturday = date.getDay() === 6;
                    const isSunday = date.getDay() === 0;
                    
                    ['S', 'Tr', 'T'].forEach(shift => {
                        const cellId = `${empIdx}_${day}_${shift}`;
                        const isSelected = scheduleData[cellId] || false;
                        const isLocked = lockedCells[cellId] || false;
                        
                        let cellClass = 'shift-cell';
                        if (isSaturday) cellClass += ' saturday';
                        if (isSunday) cellClass += ' sunday';
                        if (isSelected) cellClass += ' selected';
                        if (isLocked) cellClass += ' locked';
                        
                        html += `<td class="${cellClass}" onclick="toggleCell('${cellId}')" oncontextmenu="lockCell(event, '${cellId}')"></td>`;
                    });
                }
                
                // Thống kê
                const stats = calculateEmployeeStats(empIdx);
                html += `<td class="stats-row">${stats.total}</td>`;
                html += `<td class="stats-row">${stats.night}</td>`;
                html += `<td class="stats-row">${stats.sat}</td>`;
                html += `<td class="stats-row">${stats.sun}</td>`;
                html += '</tr>';
            });
            
            html += '</tbody>';
            table.innerHTML = html;
        }

        // Toggle cell (chọn/bỏ chọn)
        function toggleCell(cellId) {
            scheduleData[cellId] = !scheduleData[cellId];
            generateTable();
        }

        // Lock cell (chuột phải để khóa)
        function lockCell(event, cellId) {
            event.preventDefault();
            lockedCells[cellId] = !lockedCells[cellId];
            if (lockedCells[cellId]) {
                scheduleData[cellId] = true; // Tự động chọn khi khóa
            }
            generateTable();
            return false;
        }

        // Tính thống kê nhân viên
        function calculateEmployeeStats(empIdx) {
            const month = parseInt(document.getElementById('month').value);
            const year = parseInt(document.getElementById('year').value);
            
            let total = 0, night = 0, sat = 0, sun = 0;
            
            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(year, month - 1, day);
                const isSaturday = date.getDay() === 6;
                const isSunday = date.getDay() === 0;
                
                ['Tr', 'T'].forEach(shift => {
                    const cellId = `${empIdx}_${day}_${shift}`;
                    if (scheduleData[cellId]) {
                        total++;
                        if (shift === 'T') night++;
                        if (isSaturday) sat++;
                        if (isSunday) sun++;
                    }
                });
            }
            
            return { total, night, sat, sun };
        }

        // Tạo lịch tự động
        async function generateSchedule() {
            updateEmployeeData();
            
            if (employees.length < 2) {
                showError('Cần ít nhất 2 nhân viên!');
                return;
            }
            
            // Validate dữ liệu
            for (let emp of employees) {
                if (!emp.name || emp.name.trim() === '') {
                    showError('Vui lòng nhập tên cho tất cả nhân viên!');
                    return;
                }
                
                if (emp.night > emp.total) {
                    showError(`${emp.name}: Số buổi Tối (${emp.night}) không được lớn hơn Total (${emp.total})!`);
                    return;
                }
                
                if (emp.sat + emp.sun > emp.night) {
                    showError(`${emp.name}: Tổng Thứ 7 + Chủ nhật (${emp.sat + emp.sun}) không được lớn hơn số buổi Tối (${emp.night})!`);
                    return;
                }
                
                if (emp.sat + emp.sun > 5) {
                    showError(`${emp.name}: Tổng Thứ 7 + Chủ nhật tối đa là 5! (Hiện tại: ${emp.sat + emp.sun})`);
                    return;
                }
                
                const afternoon = emp.total - emp.night;
                if (afternoon < 0) {
                    showError(`${emp.name}: Số buổi Trưa không hợp lệ (Total - Night = ${afternoon})!`);
                    return;
                }
            }
            
            document.getElementById('loading').classList.add('show');
            document.getElementById('error').classList.remove('show');
            
            try {
                const response = await fetch('generate_schedule_v3.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        employees: employees,
                        daysInMonth: daysInMonth,
                        month: parseInt(document.getElementById('month').value),
                        year: parseInt(document.getElementById('year').value),
                        lockedCells: lockedCells
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    scheduleData = data.schedule;
                    generateTable();
                    
                    // Verify tổng số buổi
                    let warnings = [];
                    employees.forEach((emp, idx) => {
                        const stats = calculateEmployeeStats(idx);
                        if (stats.total !== emp.total) {
                            warnings.push(`${emp.name}: Total thực tế (${stats.total}) khác yêu cầu (${emp.total})`);
                        }
                        if (stats.night !== emp.night) {
                            warnings.push(`${emp.name}: Night thực tế (${stats.night}) khác yêu cầu (${emp.night})`);
                        }
                    });
                    
                    if (warnings.length > 0) {
                        alert('⚠️ Cảnh báo:\n' + warnings.join('\n') + '\n\nHãy điều chỉnh số buổi trực hoặc thêm/bớt ô khóa!');
                    } else {
                        alert('✅ Tạo lịch thành công và chính xác!');
                    }
                } else {
                    showError(data.error || 'Có lỗi xảy ra!');
                }
            } catch (error) {
                showError('Lỗi: ' + error.message);
            } finally {
                document.getElementById('loading').classList.remove('show');
            }
        }

        // Xóa lịch
        function clearSchedule() {
            if (confirm('Bạn có chắc muốn xóa toàn bộ lịch?')) {
                scheduleData = {};
                lockedCells = {};
                generateTable();
            }
        }

        // Import CSV
        function loadFromCSV() {
            document.getElementById('csvFile').click();
        }

        function handleCSVUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                parseCSV(e.target.result);
            };
            reader.readAsText(file);
        }

        function parseCSV(csvContent) {
            // Parse CSV logic here
            alert('CSV parsing - Coming soon!');
        }

        // Export CSV
        function exportToCSV() {
            alert('Export CSV - Coming soon!');
        }
        
        // Load dữ liệu mẫu
        function loadSampleData() {
            if (!confirm('Tải dữ liệu mẫu sẽ xóa dữ liệu hiện tại. Tiếp tục?')) {
                return;
            }
            
            // Xóa nhân viên hiện tại
            employees = [];
            
            // Dữ liệu mẫu TỪ check.csv (Y NGUYÊN)
            const sampleData = [
                { name: 'member 1', total: 13, night: 13, sat: 3, sun: 0 },  // CHỈ ca đêm
                { name: 'member 2', total: 15, night: 8, sat: 0, sun: 1 },   // Cân bằng
                { name: 'member 3', total: 23, night: 0, sat: 0, sun: 0 },   // CHỈ ca trưa (!!!!)
                { name: 'member 4', total: 14, night: 11, sat: 1, sun: 3 },  // Nhiều ca đêm
                { name: 'member 5', total: 15, night: 8, sat: 1, sun: 1 },   // Cân bằng
                { name: 'member 6', total: 14, night: 11, sat: 1, sun: 2 },  // Nhiều ca đêm
                { name: 'member 7', total: 14, night: 11, sat: 2, sun: 1 }   // Nhiều ca đêm
            ];
            
            employees = sampleData;
            updateEmployeeList();
            generateTable();
            
            const totalDays = sampleData.reduce((sum, e) => sum + e.total, 0);
            const totalNight = sampleData.reduce((sum, e) => sum + e.night, 0);
            const totalAfternoon = sampleData.reduce((sum, e) => sum + (e.total - e.night), 0);
            const totalWeekendNight = sampleData.reduce((sum, e) => sum + e.sat + e.sun, 0);
            
            alert('✅ Đã tải dữ liệu mẫu 7 nhân viên!\n\n' +
                  'Chi tiết:\n' + 
                  sampleData.map(e => '• ' + e.name + ': ' + e.total + ' ngày (' + (e.total - e.night) + ' trưa + ' + e.night + ' tối)').join('\n') +
                  '\n\n📊 Tổng kết:' +
                  '\n• Tổng ngày làm việc: ' + totalDays + ' ngày' +
                  '\n• Tổng buổi trực TỐI: ' + totalNight +
                  '\n• Tổng buổi trực TRƯA: ' + totalAfternoon +
                  '\n• Cuối tuần trực: ' + totalWeekendNight + ' (Thứ 7/CN: 2 người/ngày)' +
                  '\n\n⚠️ Quy tắc:' +
                  '\n• Thứ 7/CN: 2 người trực CẢ TRƯA & TỐI' +
                  '\n• Ngày thường: Max 4 người (2 Trưa + 2 Tối)');
        }

        // Show error
        function showError(message) {
            // Kiểm tra nếu message dài, hiển thị trong modal
            if (message.length > 200 || message.includes('\n')) {
                // Tạo modal để hiển thị lỗi chi tiết
                const modal = document.createElement('div');
                modal.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.7);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    z-index: 10000;
                `;
                
                const content = document.createElement('div');
                content.style.cssText = `
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    max-width: 800px;
                    max-height: 80vh;
                    overflow-y: auto;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
                `;
                
                const title = document.createElement('h2');
                title.textContent = '❌ Chi tiết lỗi';
                title.style.cssText = 'color: #e74c3c; margin-bottom: 20px;';
                
                const pre = document.createElement('pre');
                pre.textContent = message;
                pre.style.cssText = `
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 5px;
                    font-family: 'Courier New', monospace;
                    font-size: 13px;
                    line-height: 1.6;
                    white-space: pre-wrap;
                    word-wrap: break-word;
                `;
                
                const closeBtn = document.createElement('button');
                closeBtn.textContent = 'Đóng';
                closeBtn.style.cssText = `
                    margin-top: 20px;
                    padding: 10px 30px;
                    background: #e74c3c;
                    color: white;
                    border: none;
                    border-radius: 5px;
                    cursor: pointer;
                    font-size: 16px;
                `;
                closeBtn.onclick = () => document.body.removeChild(modal);
                
                content.appendChild(title);
                content.appendChild(pre);
                content.appendChild(closeBtn);
                modal.appendChild(content);
                document.body.appendChild(modal);
                
                // Click ngoài để đóng
                modal.onclick = (e) => {
                    if (e.target === modal) {
                        document.body.removeChild(modal);
                    }
                };
            } else {
                // Lỗi ngắn, hiển thị thông thường
                const errorDiv = document.getElementById('error');
                errorDiv.textContent = message;
                errorDiv.classList.add('show');
                setTimeout(() => errorDiv.classList.remove('show'), 5000);
            }
        }

        // Khởi tạo khi load trang
        init();
    </script>
</body>
</html>
