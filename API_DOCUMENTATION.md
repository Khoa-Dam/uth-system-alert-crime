# Crime Alert API Documentation

## Tổng quan
API hệ thống cảnh báo tội phạm và truy nã, hỗ trợ tìm kiếm báo cáo theo địa chỉ, tọa độ và khu vực.

**Base URL:** `http://127.0.0.1:8000/api`

---

## 1. Authentication APIs

### 1.1 Đăng ký tài khoản
**POST** `/register`

Tạo tài khoản mới cho user hoặc admin.

**Request Body:**
```json
{
  "name": "string (required)",
  "email": "string (required, unique)",
  "password": "string (required, min:8)",
  "role": "string (optional: user|admin, default: user)"
}
```

**Response:**
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "user",
    "created_at": "2024-01-15T10:30:00.000000Z"
  },
  "token": "1|abc123def456..."
}
```

**Example:**
```bash
curl -X POST http://127.0.0.1:8000/api/register \
 -H "Content-Type: application/json" \
 -d '{"name":"John Doe","email":"john@example.com","password":"password123"}'
```

---

### 1.2 Đăng nhập
**POST** `/login`

Đăng nhập và nhận token xác thực.

**Request Body:**
```json
{
  "email": "string (required)",
  "password": "string (required)"
}
```

**Response:**
```json
{
  "user": {
    "id": 1,
    "name": "Admin",
    "email": "admin@example.com",
    "role": "admin"
  },
  "token": "1|abc123def456..."
}
```

**Example:**
```bash
curl -X POST http://127.0.0.1:8000/api/login \
 -H "Content-Type: application/json" \
 -d '{"email":"admin@example.com","password":"password"}'
```

---

### 1.3 Thông tin user hiện tại
**GET** `/me`

Lấy thông tin user đang đăng nhập.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "id": 1,
  "name": "Admin",
  "email": "admin@example.com",
  "role": "admin",
  "created_at": "2024-01-15T10:30:00.000000Z"
}
```

**Example:**
```bash
curl http://127.0.0.1:8000/api/me \
 -H "Authorization: Bearer YOUR_TOKEN"
```

---

### 1.4 Đăng xuất
**POST** `/logout`

Thu hồi token hiện tại.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "message": "Logged out"
}
```

---

## 2. Reports APIs (Public)

### 2.1 Danh sách báo cáo
**GET** `/reports`

Lấy danh sách báo cáo với phân trang và filter.

**Query Parameters:**
- `perPage` (int, optional): Số báo cáo mỗi trang (default: 20)
- `type` (string, optional): Loại báo cáo
- `status` (int, optional): Trạng thái báo cáo
- `area_code` (string, optional): Mã khu vực

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Đối tượng truy nã giết người",
      "type": "truy_na",
      "status": 1,
      "lat": 10.7769,
      "lng": 106.7009,
      "address": "123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM",
      "district": "Quận 1",
      "reported_at": "2024-01-13T14:30:00.000000Z",
      "user": {
        "id": 1,
        "name": "Admin"
      }
    }
  ],
  "current_page": 1,
  "per_page": 20,
  "total": 5
}
```

**Example:**
```bash
# Tất cả báo cáo
curl http://127.0.0.1:8000/api/reports

# Filter theo type
curl "http://127.0.0.1:8000/api/reports?type=truy_na"

# Filter theo status
curl "http://127.0.0.1:8000/api/reports?status=0"
```

---

### 2.2 Tìm kiếm theo địa chỉ
**GET** `/reports/search`

Tìm kiếm báo cáo theo tên địa chỉ (province, district, ward, street).

**Query Parameters:**
- `address` (string, required): Địa chỉ cần tìm
- `type` (string, optional): Loại báo cáo
- `status` (int, optional): Trạng thái báo cáo
- `radius` (int, optional): Bán kính tìm kiếm (100-10000m, default: 1000)

**Response:**
```json
{
  "search_address": "Bình Thạnh",
  "total_count": 1,
  "grouped_by_district": {
    "Quận Bình Thạnh": {
      "district": "Quận Bình Thạnh",
      "count": 1,
      "reports": [
        {
          "id": 4,
          "title": "Hoạt động đáng ngờ",
          "type": "dang_ngo",
          "status": 0,
          "address": "789 Điện Biên Phủ, Phường 25, Quận Bình Thạnh, TP.HCM",
          "reported_at": "2024-01-15T15:30:00.000000Z",
          "user": {
            "id": 1,
            "name": "Admin"
          }
        }
      ]
    }
  }
}
```

**Example:**
```bash
# Tìm ở Quận Bình Thạnh
curl "http://127.0.0.1:8000/api/reports/search?address=Bình Thạnh"

# Tìm truy nã ở Quận 1
curl "http://127.0.0.1:8000/api/reports/search?address=Quận 1&type=truy_na"

# Tìm ở TP.HCM
curl "http://127.0.0.1:8000/api/reports/search?address=Hồ Chí Minh"
```

---

### 2.3 Tìm kiếm gần vị trí
**GET** `/reports/nearby`

Tìm báo cáo trong bán kính từ một điểm tọa độ.

**Query Parameters:**
- `lat` (float, required): Vĩ độ (-90 đến 90)
- `lng` (float, required): Kinh độ (-180 đến 180)
- `radius` (int, optional): Bán kính tính bằng mét (default: 1000)

**Response:**
```json
[
  {
    "id": 1,
    "title": "Đối tượng truy nã giết người",
    "type": "truy_na",
    "status": 1,
    "lat": 10.7769,
    "lng": 106.7009,
    "address": "123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM",
    "district": "Quận 1",
    "reported_at": "2024-01-13T14:30:00.000000Z"
  }
]
```

**Example:**
```bash
# Tìm trong bán kính 1km từ Quận 1
curl "http://127.0.0.1:8000/api/reports/nearby?lat=10.776&lng=106.700&radius=1000"

# Tìm trong bán kính 5km
curl "http://127.0.0.1:8000/api/reports/nearby?lat=10.776&lng=106.700&radius=5000"
```

---

### 2.4 Lấy báo cáo trong khung hình
**GET** `/reports/bounds`

Lấy báo cáo trong một khung hình chữ nhật (bounding box).

**Query Parameters:**
- `north` (float, required): Vĩ độ phía bắc
- `south` (float, required): Vĩ độ phía nam
- `east` (float, required): Kinh độ phía đông
- `west` (float, required): Kinh độ phía tây
- `type` (string, optional): Loại báo cáo
- `status` (int, optional): Trạng thái báo cáo

**Response:**
```json
{
  "count": 3,
  "reports": [
    {
      "id": 1,
      "title": "Đối tượng truy nã giết người",
      "type": "truy_na",
      "status": 1,
      "lat": 10.7769,
      "lng": 106.7009,
      "address": "123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM",
      "district": "Quận 1",
      "reported_at": "2024-01-13T14:30:00.000000Z",
      "user": {
        "id": 1,
        "name": "Admin"
      }
    }
  ]
}
```

**Example:**
```bash
# Báo cáo trong khu vực Quận 1
curl "http://127.0.0.1:8000/api/reports/bounds?north=10.8&south=10.7&east=106.8&west=106.6"

# Chỉ lấy truy nã
curl "http://127.0.0.1:8000/api/reports/bounds?north=10.8&south=10.7&east=106.8&west=106.6&type=truy_na"
```

---

### 2.5 Thống kê số lượng
**GET** `/reports/counts`

Lấy thống kê tổng số báo cáo và phân loại theo status.

**Response:**
```json
{
  "total": 5,
  "byStatus": {
    "0": 2,
    "1": 3
  }
}
```

**Example:**
```bash
curl http://127.0.0.1:8000/api/reports/counts
```

---

### 2.6 Thống kê theo khu vực
**GET** `/reports/area-stats`

Lấy thống kê số lượng báo cáo theo từng khu vực.

**Query Parameters:**
- `level` (string, optional): Cấp độ thống kê (province|district|ward, default: district)

**Response:**
```json
[
  {
    "district": "Quận 1",
    "count": 3
  },
  {
    "district": "Quận 3",
    "count": 1
  },
  {
    "district": "Quận Bình Thạnh",
    "count": 1
  }
]
```

**Example:**
```bash
# Theo quận
curl "http://127.0.0.1:8000/api/reports/area-stats?level=district"

# Theo tỉnh
curl "http://127.0.0.1:8000/api/reports/area-stats?level=province"

# Theo phường
curl "http://127.0.0.1:8000/api/reports/area-stats?level=ward"
```

---

## 3. Reports APIs (Cần đăng nhập)

### 3.1 Tạo báo cáo mới
**POST** `/reports`

Tạo báo cáo mới (cần đăng nhập).

**Headers:** `Authorization: Bearer {token}`

**Request Body:**
```json
{
  "title": "string (optional)",
  "description": "string (optional)",
  "type": "string (optional)",
  "lat": "float (optional, -90 to 90)",
  "lng": "float (optional, -180 to 180)",
  "address": "string (optional)",
  "province": "string (optional)",
  "district": "string (optional)",
  "ward": "string (optional)",
  "street": "string (optional)",
  "attachments": "array (optional)",
  "reported_at": "date (optional)"
}
```

**Response:**
```json
{
  "id": 6,
  "user_id": 1,
  "title": "Báo cáo đối tượng truy nã",
  "description": "Mô tả chi tiết...",
  "type": "truy_na",
  "lat": 10.776,
  "lng": 106.700,
  "address": "123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM",
  "province": "Hồ Chí Minh",
  "district": "Quận 1",
  "ward": "Phường Bến Nghé",
  "status": 0,
  "source": "user",
  "created_at": "2024-01-15T16:30:00.000000Z",
  "updated_at": "2024-01-15T16:30:00.000000Z"
}
```

**Example:**
```bash
curl -X POST http://127.0.0.1:8000/api/reports \
 -H "Authorization: Bearer YOUR_TOKEN" \
 -H "Content-Type: application/json" \
 -d '{
   "title": "Báo cáo đối tượng truy nã",
   "description": "Mô tả chi tiết...",
   "lat": 10.776,
   "lng": 106.700,
   "province": "Hồ Chí Minh",
   "district": "Quận 1",
   "ward": "Phường Bến Nghé",
   "address": "123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM",
   "type": "truy_na"
 }'
```

---

## 4. Admin APIs

### 4.1 Test admin
**GET** `/admin/ping`

Kiểm tra quyền admin (chỉ admin mới truy cập được).

**Headers:** `Authorization: Bearer {admin_token}`

**Response:**
```json
{
  "ok": true,
  "role": "admin"
}
```

**Example:**
```bash
curl http://127.0.0.1:8000/api/admin/ping \
 -H "Authorization: Bearer ADMIN_TOKEN"
```

---

## 5. Dữ liệu tham khảo

### 5.1 Các loại báo cáo (type)
- `truy_na` - Đối tượng truy nã
- `nghi_pham` - Nghi phạm
- `tron_chay` - Tội phạm trốn chạy
- `dang_ngo` - Hoạt động đáng ngờ
- `de_doa` - Mối đe dọa
- `giet_nguoi` - Giết người
- `bat_coc` - Bắt cóc
- `cuop_giat` - Cướp giật
- `trom_cap` - Trộm cắp

### 5.2 Trạng thái báo cáo (status)
- `0` - Chưa xử lý
- `1` - Đang xử lý
- `2` - Đã xử lý
- `3` - Đã xác nhận
- `4` - Hoàn thành

### 5.3 Vai trò user (role)
- `user` - Người dùng thường
- `admin` - Quản trị viên

---

## 6. Error Responses

### 6.1 Validation Error (422)
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

### 6.2 Authentication Error (401)
```json
{
  "message": "Unauthenticated."
}
```

### 6.3 Authorization Error (403)
```json
{
  "message": "Forbidden"
}
```

### 6.4 Not Found Error (404)
```json
{
  "message": "Not Found"
}
```

---

## 7. Rate Limiting
- Không có giới hạn rate limit hiện tại
- Khuyến nghị không gọi API quá 100 requests/phút

---

## 8. Cách sử dụng trong Frontend

### 8.1 JavaScript/Next.js
```javascript
// Tìm kiếm theo địa chỉ
const searchByAddress = async (address) => {
  const response = await fetch(`/api/reports/search?address=${encodeURIComponent(address)}`);
  return await response.json();
};

// Tìm kiếm gần vị trí
const searchNearby = async (lat, lng, radius = 1000) => {
  const response = await fetch(`/api/reports/nearby?lat=${lat}&lng=${lng}&radius=${radius}`);
  return await response.json();
};

// Tạo báo cáo mới
const createReport = async (reportData, token) => {
  const response = await fetch('/api/reports', {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    },
    body: JSON.stringify(reportData)
  });
  return await response.json();
};

// Đăng nhập
const login = async (email, password) => {
  const response = await fetch('/api/login', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({ email, password })
  });
  return await response.json();
};
```

### 8.2 React Hook Example
```javascript
import { useState, useEffect } from 'react';

const useReports = () => {
  const [reports, setReports] = useState([]);
  const [loading, setLoading] = useState(false);

  const searchReports = async (address) => {
    setLoading(true);
    try {
      const data = await searchByAddress(address);
      setReports(data.grouped_by_district);
    } catch (error) {
      console.error('Error searching reports:', error);
    } finally {
      setLoading(false);
    }
  };

  return { reports, loading, searchReports };
};
```

---

## 9. PostGIS Features
API sử dụng PostGIS để:
- Tìm kiếm theo bán kính chính xác (ST_DWithin)
- Lọc theo khung hình (ST_Within)
- Sắp xếp theo khoảng cách (ST_Distance)
- Index không gian (GIST) cho hiệu suất cao

---

## 10. Changelog
- **v1.0.0** - Initial release với đầy đủ CRUD operations
- **v1.1.0** - Thêm PostGIS support và spatial queries
- **v1.2.0** - Thêm search by address và bounds filtering
