<div class="guide-grid"><?php foreach (
    [
        [
            'Tạo đơn nhiều sản phẩm',
            'Chọn khách hàng, nhập số lượng cho sản phẩm cần đặt. Số lượng 0 nghĩa là không chọn. Bấm Tính lại tổng tiền để xem số tiền, rồi Lưu đơn hàng.',
        ],
        [
            'Quy trình xử lý',
            'Chờ xác nhận → đã xác nhận → đang giao → hoàn tất. Chỉ sửa đơn đang chờ. Hủy được trước khi giao và phải nhập lý do. Các thao tác cần xác nhận sẽ có trang xác nhận riêng.',
        ],
        [
            'Theo dõi tồn kho',
            'Tạo đơn giữ hàng, sửa đơn điều chỉnh tồn, hủy hoặc xóa đơn chờ hoàn kho. Đơn không đủ hàng bị từ chối và không làm thay đổi dữ liệu cũ.',
        ],
        [
            'Tìm kiếm và báo cáo',
            'Nhập từ khóa, trạng thái, ngày đặt rồi bấm Áp dụng. Có sắp xếp, phân trang và chế độ bảng. Báo cáo chỉ tính doanh thu đơn hoàn tất; nút Xuất CSV áp dụng bộ lọc hiện tại.',
        ],
        [
            'In phiếu đơn hàng',
            'Mở chi tiết đơn, chọn Phiếu để in rồi nhấn Ctrl + P trong trình duyệt. Có thể chọn máy in hoặc lưu PDF.',
        ],
        [
            'Phân quyền',
            'Quản trị viên quản lý tài khoản, danh mục và quyền xóa. Nhân viên xử lý đơn, thêm/sửa khách hàng, xem kho và báo cáo. Các thao tác được kiểm tra quyền trước khi lưu.',
        ],
    ]
    as [$heading, $body]
): ?><article class="guide-card"><h3><?= e($heading) ?></h3><p><?= e(
    $body,
) ?></p></article><?php endforeach; ?></div>
