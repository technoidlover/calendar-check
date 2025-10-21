# Hệ Thống Sắp Xếp Lịch Làm Việc

Một ứng dụng web PHP để tự động sắp xếp lịch làm việc theo ca với sự hỗ trợ của AI Gemini.

## Tính Năng

### 🎯 Quy Tắc Làm Việc
1. **3 ca làm việc**: Sáng, Trưa, Tối
2. **Ca sáng bắt buộc**: Tất cả mọi người làm việc đều phải làm ca sáng
3. **Không trùng ca**: Ai trực trưa sẽ không trực tối cùng ngày
4. **Nghỉ sau ca đêm**: Ai trực tối hôm nay sẽ được nghỉ hoàn toàn ngày hôm sau
5. **Đủ người**: Mỗi ca trưa và tối phải có đủ 2 người
6. **Sắp xếp đều**: Lịch được phân bổ đều cho từng người và từng tuần
7. **Nghỉ linh hoạt**: Thi thoảng có nghỉ 2 ngày liên tục nếu điều kiện cho phép

### 🤖 Tích Hợp AI
- Sử dụng **Google Gemini AI** để tối ưu hóa lịch làm việc
- Thuật toán dự phòng bằng PHP nếu AI không khả dụng
- Tự động validate và đảm bảo tuân thủ quy tắc

### 💻 Giao Diện
- Thiết kế hiện đại, responsive
- Form nhập liệu trực quan
- Hiển thị lịch dạng bảng với màu sắc phân biệt ca
- Thống kê chi tiết cho từng nhân viên

## Cài Đặt

### Yêu Cầu
- PHP 7.4 trở lên
- Extension PHP: curl, json
- Web server (Apache, Nginx, hoặc PHP built-in server)

### Các Bước

1. **Clone hoặc download dự án**
   ```bash
   # Đặt các file vào thư mục web của bạn
   ```

2. **Cấu hình API Key**
   - Mở file `config.php`
   - API Key Gemini đã được cấu hình sẵn:
     ```php
     define('GEMINI_API_KEY', 'AIzaSyBymV480Vl-QuXhu6iEkYo4OmCm5RWgmvE');
     ```

3. **Chạy ứng dụng**

   **Cách 1: Sử dụng PHP Built-in Server (Khuyến nghị cho test)**
   ```bash
   # Mở PowerShell và chạy:
   cd "C:\Users\MinhNH (HN-IID-Tech)\Downloads\lịch làm"
   php -S localhost:8000
   ```
   Sau đó truy cập: `http://localhost:8000/index.php`

   **Cách 2: Sử dụng XAMPP/WAMP**
   - Copy thư mục vào `htdocs` (XAMPP) hoặc `www` (WAMP)
   - Truy cập: `http://localhost/lịch-làm/index.php`

## Hướng Dẫn Sử Dụng

### 1. Nhập Thông Tin Tháng
- Chọn tháng, năm
- Nhập số ngày trong tháng (tự động tính dựa trên tháng/năm)

### 2. Thêm Nhân Viên
- Nhấn nút **"➕ Thêm Nhân Viên"** để thêm
- Nhập thông tin cho mỗi người:
  - **Tên nhân viên**: Ví dụ "Nguyễn Văn A"
  - **Số buổi trực trưa**: Ví dụ 6
  - **Số buổi trực tối**: Ví dụ 8
- Hệ thống tự động tính tổng buổi trực

### 3. Tạo Lịch
- Nhấn nút **"🚀 Tạo Lịch Làm Việc"**
- Chờ AI xử lý (khoảng 5-10 giây)
- Xem kết quả lịch làm việc được tạo

### 4. Đọc Kết Quả
- **Bảng lịch**: Hiển thị ca làm việc của từng người theo ngày
  - 🟡 Vàng: Ca sáng
  - 🔵 Xanh: Ca trưa  
  - 🔴 Đỏ: Ca tối
  - 🟢 Xanh lá: Nghỉ
- **Thống kê**: Tổng hợp số buổi trực của từng người

## Cấu Trúc Dự Án

```
lịch-làm/
├── index.php              # Giao diện chính
├── config.php             # Cấu hình và constants
├── schedule.php           # Logic sắp xếp lịch (thuật toán PHP)
├── gemini.php             # Tích hợp Gemini AI
├── generate_schedule.php  # API endpoint xử lý request
└── README.md              # Tài liệu hướng dẫn
```

## Ví Dụ

### Input
```
Tháng: 10/2025 (30 ngày)

Nhân viên:
- Nguyễn Văn A: 6 buổi trưa, 8 buổi tối (tổng 14 buổi)
- Trần Thị B: 5 buổi trưa, 7 buổi tối (tổng 12 buổi)
- Lê Văn C: 7 buổi trưa, 6 buổi tối (tổng 13 buổi)
- Phạm Thị D: 4 buổi trưa, 9 buổi tối (tổng 13 buổi)
```

### Output
Hệ thống sẽ tạo lịch 30 ngày với:
- Mỗi ngày có đủ 2 người trực trưa và 2 người trực tối
- Ai trực tối hôm nay sẽ nghỉ ngày mai
- Không ai vừa trực trưa vừa trực tối cùng ngày
- Phân bổ đều các ca trong tháng

## Xử Lý Lỗi

### Lỗi Thường Gặp

1. **"Không thể kết nối Gemini API"**
   - Kiểm tra kết nối internet
   - Hệ thống sẽ tự động dùng thuật toán PHP dự phòng

2. **"Không đủ người trực"**
   - Cần ít nhất 2 nhân viên
   - Tổng số buổi trực phải đủ để phân bổ

3. **"Số buổi trực không hợp lệ"**
   - Kiểm tra lại số buổi trực trưa/tối của từng người
   - Đảm bảo tổng số buổi hợp lý với số ngày trong tháng

## Công Nghệ Sử Dụng

- **Backend**: PHP 7.4+
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **AI**: Google Gemini AI API
- **Styling**: Custom CSS với gradient design

## Bảo Mật

- API Key được lưu trong file config.php
- Validate dữ liệu đầu vào
- Xử lý lỗi an toàn
- **Lưu ý**: Trong môi trường production, nên:
  - Sử dụng biến môi trường cho API key
  - Thêm authentication
  - Giới hạn rate limiting

## Tùy Chỉnh

### Thay đổi số người tối thiểu mỗi ca
Trong `config.php`:
```php
define('MIN_AFTERNOON_NIGHT_WORKERS', 2); // Đổi số này
```

### Thay đổi số ngày mặc định
Trong `config.php`:
```php
define('DAYS_IN_MONTH', 30); // Đổi số này
```

## Hỗ Trợ

Nếu gặp vấn đề:
1. Kiểm tra PHP version: `php -v`
2. Kiểm tra extension: `php -m`
3. Xem error log trong file hoặc console

## License

Free to use for personal and commercial projects.

## Tác Giả

Được phát triển với ❤️ và sự hỗ trợ của AI

---

**Chúc bạn sắp xếp lịch thành công! 🎉**
