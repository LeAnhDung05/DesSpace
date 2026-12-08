# DeSpace — Nền tảng Thương mại Điện tử Nội thất 3D & AR

Hệ thống thương mại điện tử chuyên biệt cho nội thất cao cấp với trải nghiệm trực quan hóa không gian thực tế tăng cường 3D/AR. Dự án được chuyển đổi công nghệ (re-platforming) toàn diện từ mã nguồn **BTTTS_5** (Furniva / AXGNUD) sang kiến trúc chuẩn hóa **WordPress + WooCommerce + PHP 8.3 + MySQL 8.4**.

**Mã dự án:** DESPACE-2026  
**Thời gian thực hiện:** 19/10/2026 – 29/11/2026  
**Nhóm thực hiện:** 5 thành viên (M1 – M5)

---

## 1. PHÂN CÔNG 5 MODULE & THÀNH VIÊN NHÓM

| Module | Thành viên | GitHub username | Trách nhiệm chính |
|---|---|---|---|
| **M1** | Thành viên 01 | [@hoangHT-w](https://github.com/hoangHT-w) | **Phòng trưng bày 3D/AR:** Quản lý metadata GLB, `<model-viewer>`, WebXR & Apple AR Quick Look fallback. |
| **M2** | Thành viên 02 | [@Anvu-IFBB](https://github.com/Anvu-IFBB) | **Giao diện Premium & Danh mục:** Child Theme `despace-child`, trang chủ 8 Acts, bộ lọc đa tiêu chí AJAX, trang nội dung & SEO. |
| **M3** | Thành viên 03 | [@LeAnhDung05](https://github.com/LeAnhDung05) | **Giỏ hàng & Đơn hàng:** Giỏ hàng AJAX drawer, mã giảm giá, thanh toán COD/BACS QR, tra cứu đơn an toàn (IDOR Guard), giao vận VN 2 cấp. |
| **M4** | Thành viên 04 | [@Mod3r3d](https://github.com/Mod3r3d) | **Truy vết tồn kho:** Nhật ký biến động kho chống trùng `wp_despace_inventory_logs`, observer bắt sự kiện kho WooCommerce, xuất CSV an toàn. |
| **M5** | Thành viên 05 | [@HaDiLuc](https://github.com/HaDiLuc) | **Dashboard & Tích hợp:** Quản trị DeSpace Admin Hub, REST API Contract, phân quyền RBAC `despace_staff`, điều phối release & kiểm thử UAT. |

Toàn bộ 37 Issues (`#1` đến `#37`) trên GitHub đã được phân công và hoàn thiện 100% nghiệm thu.

---

## 2. MỤC TIÊU VÀ NGUYÊN TẮC CHUYỂN ĐỔI

- **Bảo toàn 100% dữ liệu & sản phẩm:** Giữ nguyên 40 sản phẩm nội thất chính thức (SKU `AXG-STR-001` đến `AXG-STR-040`), 94 tệp nhị phân 3D (47 cặp GLB + USDZ gồm 40 sản phẩm chuẩn & 7 mẫu bộ sưu tập), thư viện ảnh sản phẩm `despace_AXG-STR-*` (1.553 tệp), và hệ thống nhật ký kiểm toán kho `wp_despace_inventory_logs`.
- **Bảo tồn toàn vẹn thiết kế & UX:** Giữ trọn ngôn ngữ thiết kế tối giản Apple × Muji, typography Plus Jakarta Sans & Newsreader serif, kịch bản trang chủ 8 Acts, và Canvas tương tác AR Room Visualizer.
- **Chuẩn hóa kiến trúc:**
  - Tách bạch giao diện vào Child Theme: `wordpress/wp-content/themes/despace-child`.
  - Đóng gói toàn bộ nghiệp vụ mở rộng vào Core Plugin: `wordpress/wp-content/plugins/despace-core` theo kiến trúc PSR-4.
  - Tận dụng chuẩn WooCommerce High-Performance Order Storage (HPOS) với bảng đơn hàng thuần `wp_wc_orders`.
  - Phân quyền nghiệp vụ an toàn (RBAC) với vai trò riêng `despace_staff`.

---

## 3. KIẾN TRÚC MÃ NGUỒN (DIRECTORY STRUCTURE)

```text
DeSpace/
├── .github/
│   ├── pull_request_template.md                   # Mẫu Pull Request chuẩn hóa
│   └── workflows/php-lint.yml                     # CI Checks (PHP 8.3 lint + 308 unit tests, JS, Bash, Python 19 tests)
├── database/
│   ├── despace_seed_data.sql                      # Bản seed MySQL 8.4 đã đồng bộ đầy đủ & làm sạch PII/secrets
│   ├── despace_seed_data.sql.gz                   # Bản nén phục vụ đồng bộ nhanh
│   ├── despace_products_40.csv                    # Danh mục xuất chuẩn 40 sản phẩm DeSpace
│   └── dong_bo_database.{sh,bat}                  # Script đồng bộ CSDL cho macOS/Linux/Windows
├── desktop_app/                                   # Ứng dụng DeSpace 3D Studio Desktop (Python 3 + Tkinter)
│   ├── main.py                                    # Entrypoint GUI / Headless Daemon / CLI Publisher / Excel Batch
│   ├── config.py                                  # Cấu hình env & lưu settings.json quyền 0o600
│   ├── core/
│   │   ├── reconstruction_engine.py               # Orchestrator Hybrid 3D Engine (PBR Atlas, Archetype & Thumbnail)
│   │   ├── geometry_builders.py                   # Bộ dựng hình học tham số nội thất & khớp động (doors/drawers)
│   │   ├── exporters_3d.py                        # Đóng gói nhị phân Khronos glTF 2.0 (.glb) & Apple 64-byte (.usdz)
│   │   ├── cloud_ai_3d.py                         # Client Cloud AI (Fal.ai/Tripo3D), chuẩn hóa tỷ lệ 1:1 & trích xuất GLB
│   │   ├── local_server.py                        # Local Webhook HTTP Server (127.0.0.1:58300, HMAC + CORS allowlist)
│   │   ├── sync_client.py                         # REST Client đồng bộ 2 chiều với /wp-json/despace/v1/desktop-3d
│   │   └── excel_processor.py                     # Nhập/xuất template Excel .xlsx/.csv dựng 3D hàng loạt
│   └── ui/app_window.py                           # Giao diện điều khiển Desktop Studio
├── docker/
│   └── php-despace.ini                            # Cấu hình PHP 8.3 (memory_limit 512M, upload 64M)
├── docs/                                          # Tài liệu kiến trúc, bảo mật, QA/UAT, hướng dẫn Docker & Báo cáo DOCX
├── tests/                                         # Bộ kiểm thử tự động đa tầng (PHP, Python, Playwright E2E)
├── compose.yaml                                   # Docker Compose (WordPress 7.1.4 PHP 8.3, MySQL 8.4.13, Mailpit, WP-CLI)
├── start_mobile_ar_tunnel.sh                      # Khởi tạo Cloudflare HTTPS Tunnel kiểm thử AR trên điện thoại thật
├── wordpress/
│   └── wp-content/
│       ├── mu-plugins/
│       │   ├── despace-store-admin.{php,css}      # DeSpace Admin Cockpit tập trung
│       │   ├── despace-wc-admin.{php,css}         # Tinh chỉnh giao diện màn hình WooCommerce Admin
│       │   ├── dynamic-tunnel.php                 # Hỗ trợ nhận diện host tunnel/proxy cục bộ (opt-in local only)
│       │   └── despace-smtp.php                   # Định tuyến email thử nghiệm qua Mailpit (non-production only)
│       ├── themes/
│       │   └── despace-child/                     # Child Theme của Astra (thuần tầng giao diện)
│       │       ├── functions.php                  # Bootstrap gọn (~64 dòng) nạp các module trình bày trong inc/
│       │       ├── style.css                      # Design tokens --despace-* & shell giao diện toàn cục (~7.580 dòng)
│       │       ├── assets/css/editorial-pages.css # CSS trang Tạp chí, Giới thiệu, Liên hệ & 404 (nạp có điều kiện)
│       │       ├── front-page.php                 # Trang chủ kịch bản 8 Acts & Room Lookbook
│       │       ├── page-ar-visualizer.php         # Phòng trực quan hóa không gian 3D/AR
│       │       ├── page-wishlist.php              # Danh sách sản phẩm yêu thích
│       │       ├── page-cart.php                  # Giỏ hàng tùy biến
│       │       ├── woocommerce/                   # Template override WooCommerce chuẩn
│       │       └── inc/                           # Module trình bày tách lớp (seo-routing, assets, catalog-query, woocommerce-ui, ajax-cart, ajax-wishlist, i18n, AR UI, Auth Gate)
│       └── plugins/
│           └── despace-core/                      # Core Plugin nghiệp vụ riêng DeSpace
│               ├── despace-core.php               # Điểm khởi chạy & PSR-4 autoloader
│               └── includes/
│                   ├── Plugin.php                 # Plugin bootstrap & HPOS declaration
│                   ├── Product-3D/                # Quản lý mô hình 3D, AI 3D Pipeline, 3D Admin Manager, MIME magic-byte & Desktop 3D Sync
│                   ├── Catalog/                   # Lọc danh mục & AI Interior Concierge (Gemini 2.5 Flash RAG + Spatial Fit)
│                   ├── Checkout-Orders/           # Cart, Coupon, Checkout, VietQR, IDOR Order Guard, Địa giới VN 2025
│                   ├── Inventory/                 # Hệ thống kiểm toán tồn kho idempotent & xuất CSV an toàn
│                   ├── Reports/                   # Báo cáo doanh thu hợp lệ HPOS & Top 10 sản phẩm
│                   ├── REST-API/                  # Endpoints REST API /despace/v1 có xác thực quyền
│                   ├── Admin/                     # DeSpace Admin Hub & Quản lý tư vấn/Showroom (contact-inquiries.php)
│                   ├── Seasonal/                  # Chế độ giao diện Mùa lễ (Noel Zero-Footprint, 3 preset, hẹn lịch)
│                   └── Security/                  # Quản lý vai trò RBAC (despace_staff)
└── README.md
```

---

## 4. KHỞI CHẠY VÀ VẬN HÀNH THỬ NGHIỆM (LOCAL DOCKER)

Khởi chạy môi trường local bằng Docker Desktop theo hướng dẫn tại [`docs/LOCAL_DOCKER_SETUP.md`](docs/LOCAL_DOCKER_SETUP.md). Tóm tắt:

```powershell
Copy-Item .env.example .env
docker compose up -d
```

Lần chạy đầu tiên cần chỉnh mật khẩu MySQL trong `.env`. File SQL mẫu chỉ được nạp vào database Docker mới, chưa có dữ liệu.

Repo không lưu theme cha và plugin bên thứ ba. Theo [`docs/LOCAL_DOCKER_SETUP.md`](docs/LOCAL_DOCKER_SETUP.md), sau khi database sẵn sàng cần cài đúng các phiên bản chuẩn bằng WP-CLI:

```bash
docker compose run --rm wpcli plugin install woocommerce --version=11.1.2 --activate --path=/var/www/html
docker compose run --rm wpcli theme install astra --version=4.14.0 --path=/var/www/html
docker compose run --rm wpcli plugin install yith-woocommerce-wishlist --version=4.19.0 --activate --path=/var/www/html
docker compose run --rm wpcli plugin install translatepress-multilingual --version=3.3.7 --activate --path=/var/www/html
docker compose run --rm wpcli plugin activate despace-core --path=/var/www/html
docker compose run --rm wpcli rewrite flush --hard --path=/var/www/html
```

### 4.1. Khởi chạy Ứng dụng Desktop 3D Studio (Python)
```bash
pip install -r desktop_app/requirements.txt
python3 desktop_app/main.py            # Giao diện GUI Desktop 3D Studio
python3 desktop_app/main.py --headless # Chế độ daemon đồng bộ nền (port 58300)
```

### 4.2. Các dịch vụ đang chạy
- **Frontend / CMS:** `http://localhost:8090/` (WordPress 7.1.4, PHP 8.3 Apache).
- **Cơ sở dữ liệu:** MySQL 8.4.13 (chỉ truy cập nội bộ qua mạng Docker).
- **Mailpit SMTP UI:** `http://localhost:8026/` (bắt toàn bộ email giao dịch môi trường local).

### 4.3. Tài khoản kiểm thử
| Vai trò | Tên đăng nhập | Mật khẩu | Quyền hạn chính |
|---|---|---|---|
| **Administrator** | `admin` | *(Tài khoản có trong database mẫu hoặc cấu hình qua `.env`)* | Toàn quyền quản trị hệ thống, plugins, cài đặt |
| **DeSpace Staff** | `staff` | `StaffPass123!` | Quản lý mô hình 3D, kiểm toán kho, xem báo cáo |
| **Customer** | `customer` | `CustomerPass123!` | Đặt hàng, theo dõi đơn, lưu danh sách yêu thích |

---

## 5. BỘ ĐỊNH TUYẾN CHÍNH (ENDPOINTS MATRIX)

| Tuyến đường | Mô tả chức năng | Mã trạng thái |
|---|---|:---:|
| `http://localhost:8090/` | Trang chủ 8 Acts Storytelling | **200 OK** |
| `http://localhost:8090/shop/` | Danh mục & Bộ lọc sản phẩm | **200 OK** |
| `http://localhost:8090/product/tu-giay-3-canh-despace-metro-van-go-linear/` | Chi tiết sản phẩm tích hợp mô hình 3D tương tác | **200 OK** |
| `http://localhost:8090/ar-room-visualizer/` | Không gian trải nghiệm AR Room WebGL | **200 OK** |
| `http://localhost:8090/cart/` | Giỏ hàng & Mini-cart Drawer | **200 OK** |
| `http://localhost:8090/checkout/` | Thanh toán (Hỗ trợ COD & Vietcombank BACS) | **200 OK** |
| `http://localhost:8090/wishlist/` | Danh sách sản phẩm yêu thích | **200 OK** |
| `http://localhost:8090/blog/` | Tạp chí cẩm nang nội thất DeSpace Journal | **200 OK** |
| `http://localhost:8090/wp-admin/admin.php?page=despace-hub` | DeSpace Admin Hub Dashboard | **200 OK** |
| `http://localhost:8090/wp-admin/admin.php?page=despace-reports` | Bảng điều khiển Báo cáo Doanh thu & KPI M5 | **200 OK** |
| `http://localhost:8090/wp-json/despace/v1/3d-models/46` | REST API lấy siêu dữ liệu & URL mô hình 3D | **200 OK** |
| `http://localhost:8090/wp-json/despace/v1/products/filter?min_price=1000000` | REST API lọc sản phẩm theo khoảng giá | **200 OK** |
| `http://localhost:8090/wp-json/despace/v1/dashboard/metrics` | REST API thống kê doanh thu hợp lệ, đơn hàng & Top 10 | **200 OK** |

---

## 6. KẾT QUẢ KIỂM THỬ TỰ ĐỘNG (AUTOMATED TEST MATRIX)

Dự án sở hữu bộ kiểm thử tự động đa tầng tích hợp CI (`.github/workflows/php-lint.yml`):
- **Standalone PHP Unit & Matrix Suites (chạy trên PHP 8.3 — 308 / 308 PASS):**
  1. `tests/test-rbac-matrix.php`: 30/30 PASS (RBAC, capabilities, HPOS declaration).
  2. `tests/test-dashboard-matrix.php`: 20/20 PASS (M5 KPI Dashboard, HPOS `wc_get_orders()`, valid revenue, Top 10, ES6+ Fetch).
  3. `tests/test-inventory-matrix.php`: 28/28 PASS (T01–T28 stock lifecycle & idempotency).
  4. `tests/test-desktop-3d-sync.php`: 13/13 PASS (Multi-angle 3D sync, REST auth, one-click publish).
  5. `tests/test-m3-cart-unit.php`: 18/18 PASS.
  6. `tests/test-m3-checkout-unit.php`: 28/28 PASS.
  7. `tests/test-m3-payment-unit.php`: 33/33 PASS.
  8. `tests/test-m3-shipping-unit.php`: 18/18 PASS.
  9. `tests/test-m3-account-unit.php`: 27/27 PASS.
  10. `tests/test-m3-order-tracking-unit.php`: 28/28 PASS (IDOR guard, HMAC rate-limit, no-store).
  11. `tests/test-m3-coupon-unit.php`: 17/17 PASS.
  12. `tests/test-m3-email-unit.php`: 16/16 PASS.
  13. `tests/test-m3-vietnam-regions-unit.php`: 12/12 PASS (34 tỉnh / 3.321 xã).
  14. `tests/test-seasonal-noel-unit.php`: 20/20 PASS (Zero-Footprint Noel Mode, 3 presets, auto-schedule).
- **Python Desktop 3D Studio Core Suite (19 / 19 PASS):**
  15. `tests/test_desktop_app_core.py`: 19/19 PASS (`TC-PY01` đến `TC-PY19`: glTF 2.0 binary, USDZ 64-byte alignment, articulated pivots, Cloud AI calibrated GLB→USDZ extraction, HMAC local server).
- **Live Integration, UAT & Playwright E2E Suites:**
  16. `tests/test-inventory-integration-live.php` (9/9), `tests/test-m4-order-context-live.php` (32/32), `tests/test-m3-wc113-smoke.php` (11/11), `tests/uat-phase6*.php`, `tests/visual/frontend-audit.spec.cjs` (44/44 viewports PASS), và `docs/QA_UAT_REPORT.md` (TC-01 đến TC-12).

---

## 7. CÁC GIỚI HẠN ĐÃ BIẾT CỦA BẢN MVP (KNOWN LIMITATIONS)

Nhằm đảm bảo tính minh bạch khi chuyển giao và nghiệm thu đề tài, nhóm ghi nhận các giới hạn kỹ thuật được chấp nhận trong phạm vi MVP 6 tuần (chi tiết tại [QA_UAT_REPORT.md](docs/QA_UAT_REPORT.md)):
1. **Cổng thanh toán tự động (Automated Payment Gateways):** Bản MVP hỗ trợ hoàn chỉnh 2 phương thức COD và Chuyển khoản ngân hàng thủ công (BACS kèm mã QR Vietcombank). Chưa tích hợp cổng tự động (VNPay/MoMo/Stripe) do yêu cầu pháp lý về giấy phép kinh doanh doanh nghiệp.
2. **Kích thước và hiệu ứng mô hình 3D (3D Asset Constraints):** Tối ưu ở mức 8MB – 15MB với chất liệu PBR chuẩn. Chưa tích hợp hiệu ứng bung nổ cấu kiện (Exploded View) hoặc đổi màu vải bọc 3D real-time trên cùng một file GLB.
3. **Quản lý kho đơn điểm (Single-Warehouse Inventory):** Quản lý xuất/nhập/tồn tập trung dựa trên hệ thống kho WooCommerce chuẩn, chưa hỗ trợ định tuyến kho đa chi nhánh theo vị trí địa lý.
4. **Tra cứu đơn hàng khách vãng lai (Guest Order Lookup):** Khách vãng lai bắt buộc nhập chính xác cặp Mã đơn hàng + Email đặt hàng để chống IDOR; chưa tích hợp OTP qua SMS.
5. **Chế độ AR trên Desktop:** Do webcam máy tính để bàn không có cảm biến con quay hồi chuyển và đo chiều sâu (LiDAR/ToF), chế độ AR kích hoạt trực tiếp trên thiết bị di động có ARCore / ARKit; trên Desktop hệ thống cung cấp mã QR Code thông minh để quét camera điện thoại mở nhanh.
