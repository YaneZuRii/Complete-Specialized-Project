<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();
require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$message = trim($input['message'] ?? $_GET['message'] ?? '');

if (empty($message)) {
    echo json_encode(['success' => false, 'error' => 'Vui lòng nhập câu hỏi']);
    exit;
}

$msg_lower = mb_strtolower($message, 'UTF-8');

$conn->set_charset('utf8mb4');

// Từ khóa và câu trả lời
$responses = [];

if (preg_match('/\b(giá|giá cả|bao nhiêu|chi phí|phí|tiền|cost|price)\b/u', $msg_lower)) {
    $responses[] = "💵 **Về giá thuê:**\n\n";
    $responses[] = "• **Test:** 200.000đ - 300.000đ\n";
    $responses[] = "• **Fest:** 400.000đ - 500.000đ\n";
    $responses[] = "• **Shoot:** 450.000đ - 600.000đ\n";
    $responses[] = "• **GTD (Giữ để dành):** 500.000đ\n";
    $responses[] = "• **Cọc slot:** 100.000đ (sẽ được hoàn lại khi trả đồ)\n\n";
    $responses[] = "Giá có thể thay đổi tùy theo sản phẩm. Vui lòng xem chi tiết ở từng sản phẩm!";
}

elseif (preg_match('/\b(quy định|nội quy|quy tắc|luật|rule|regulation)\b/u', $msg_lower)) {
    $responses[] = "📋 **Quy định thuê đồ:**\n\n";
    $responses[] = "1. **Cọc slot:** 100.000đ (hoàn lại khi trả đồ)\n";
    $responses[] = "2. **GTD:** 400.000d - 500.000đ (hoàn lại khi trả đồ)\n";
    $responses[] = "3. **Thanh toán:** Có thể cọc slot hoặc chuyển khoản full\n";
    $responses[] = "4. **Nhận hàng:** Giao hàng hoặc đến lấy\n";
    $responses[] = "5. **Trả đồ:** Đúng hạn, đúng tình trạng\n\n";
    $responses[] = "Vui lòng đọc kỹ quy định tại trang 'Quy định' để biết thêm chi tiết!";
}

elseif (preg_match('/\b(cách thuê|thuê như thế nào|hướng dẫn|hướng dẫn thuê|how to rent|process)\b/u', $msg_lower)) {
    $responses[] = "📝 **Cách thuê đồ:**\n\n";
    $responses[] = "**Bước 1:** Chọn sản phẩm bạn muốn thuê\n";
    $responses[] = "**Bước 2:** Nhấn nút 'Thuê' trên trang chi tiết sản phẩm\n";
    $responses[] = "**Bước 3:** Điền thông tin (tên, SĐT, email, địa chỉ)\n";
    $responses[] = "**Bước 4:** Chọn loại thuê (Test/Fest/Shoot) và ngày thuê\n";
    $responses[] = "**Bước 5:** Chọn phương thức thanh toán và hoàn tất đơn hàng\n";
    $responses[] = "**Bước 6:** Nhân viên sẽ xác nhận đơn hàng của bạn\n\n";
    $responses[] = "Sau khi đơn hàng được xác nhận, bạn sẽ nhận được thông báo!";
}

elseif (preg_match('/\b(size|kích thước|vừa|nhỏ|to|rộng|chật)\b/u', $msg_lower)) {
    $responses[] = "📏 **Về size:**\n\n";
    $responses[] = "• Hầu hết sản phẩm có size **S - M**\n";
    $responses[] = "• Giày thường size **37 - 38**\n";
    $responses[] = "• Nếu bạn cần size khác, vui lòng liên hệ trực tiếp với shop để được tư vấn!\n\n";
    $responses[] = "Bạn có thể xem thông tin size chi tiết ở từng sản phẩm.";
}

elseif (preg_match('/\b(thời gian|bao lâu|khi nào|ngày|thời hạn|deadline)\b/u', $msg_lower)) {
    $responses[] = "⏰ **Về thời gian thuê:**\n\n";
    $responses[] = "• **Ngày lấy:** Tự động tính từ ngày thuê (thường là trước 1-2 ngày)\n";
    $responses[] = "• **Ngày trả:** Tự động tính theo loại thuê\n";
    $responses[] = "• **Test:** 1-2 ngày\n";
    $responses[] = "• **Fest:** 2-3 ngày\n";
    $responses[] = "• **Shoot:** 1-2 ngày\n\n";
    $responses[] = "Vui lòng chọn ngày thuê phù hợp với nhu cầu của bạn!";
}

elseif (preg_match('/\b(thanh toán|trả tiền|chuyển khoản|payment|pay|nạp tiền|số dư)\b/u', $msg_lower)) {
    $responses[] = "💳 **Về thanh toán:**\n\n";
    $responses[] = "• **Cọc slot:** 100.000đ (giữ chỗ, hoàn lại khi trả đồ)\n";
    $responses[] = "• **Chuyển khoản full:** Thanh toán toàn bộ tiền thuê + GTD\n";
    $responses[] = "• **Số dư:** Bạn có thể nạp tiền vào số dư tài khoản để thanh toán nhanh hơn\n";
    $responses[] = "• **Hoàn tiền:** GTD + cọc slot sẽ được hoàn lại khi trả đồ đúng hạn và đúng tình trạng\n\n";
    $responses[] = "Số dư sẽ tự động được trừ khi bạn đặt hàng thành công!";
}

elseif (preg_match('/\b(genshin|league|valorant|hsr|liên quân|áo dài|nhật bình|váy tiệc|cosplay)\b/u', $msg_lower)) {
    $category = '';
    if (preg_match('/genshin/i', $msg_lower)) $category = 'Genshin Impact';
    elseif (preg_match('/league|league of legends|lol/i', $msg_lower)) $category = 'League of Legends';
    elseif (preg_match('/valorant/i', $msg_lower)) $category = 'Valorant';
    elseif (preg_match('/hsr|honkai/i', $msg_lower)) $category = 'HSR';
    elseif (preg_match('/liên quân/i', $msg_lower)) $category = 'Liên quân';
    elseif (preg_match('/áo dài/i', $msg_lower)) $category = 'Áo dài';
    elseif (preg_match('/nhật bình/i', $msg_lower)) $category = 'Nhật bình';
    elseif (preg_match('/váy tiệc|dạ hội/i', $msg_lower)) $category = 'Váy tiệc';
    
    if ($category) {
        try {
            $prod_sql = "SELECT id, name, test, fest, shoot, gtd, cover_image FROM products WHERE category = ? ORDER BY id DESC LIMIT 3";
            $prod_stmt = $conn->prepare($prod_sql);
            if ($prod_stmt) {
                $prod_stmt->bind_param('s', $category);
                $prod_stmt->execute();
                $prod_result = $prod_stmt->get_result();
                $products = [];
                while ($row = $prod_result->fetch_assoc()) {
                    $products[] = $row;
                }
                $prod_stmt->close();
                
                if (!empty($products)) {
                    $responses[] = "🎭 **Sản phẩm {$category}:**\n\n";
                    foreach ($products as $prod) {
                        $responses[] = "• **{$prod['name']}**\n";
                        $responses[] = "  - Test: " . number_format($prod['test'], 0, ',', '.') . "đ\n";
                        $responses[] = "  - Fest: " . number_format($prod['fest'], 0, ',', '.') . "đ\n";
                        $responses[] = "  - Shoot: " . number_format($prod['shoot'], 0, ',', '.') . "đ\n";
                        $responses[] = "  - GTD: " . number_format($prod['gtd'], 0, ',', '.') . "đ\n\n";
                    }
                    $responses[] = "Xem thêm sản phẩm tại trang sản phẩm!";
                } else {
                    $responses[] = "Hiện tại chưa có sản phẩm {$category} trong kho. Vui lòng liên hệ shop để biết thêm!";
                }
            }
        } catch (mysqli_sql_exception $e) {
            $responses[] = "Có sản phẩm {$category} trong shop! Vui lòng xem tại trang sản phẩm để biết chi tiết.";
        }
    } else {
        $responses[] = "Shop có nhiều loại trang phục: Cosplay (Genshin, League, Valorant...), Trang phục Việt (Áo dài, Nhật bình...), Váy dạ hội. Bạn muốn xem loại nào?";
    }
}

elseif (preg_match('/\b(liên hệ|contact|facebook|zalo|số điện thoại|phone|hotline)\b/u', $msg_lower)) {
    $responses[] = "📞 **Liên hệ shop:**\n\n";
    $responses[] = "• **Facebook:** https://www.facebook.com/share/1FEHAwFTyQ/?mibextid=wwXIfr\n";
    $responses[] = "• **Zalo:** https://zalo.me/84901234567\n";
    $responses[] = "• **Nhắn tin trực tiếp:** Sử dụng tính năng 'Nhắn tin trực tiếp' trên website\n\n";
    $responses[] = "Shop sẽ phản hồi bạn sớm nhất có thể!";
}

elseif (preg_match('/\b(xin chào|chào|hello|hi|hey|good morning|good afternoon)\b/u', $msg_lower)) {
    $responses[] = "👋 Xin chào! Tôi là AI trợ lý của ZuRii Shop.\n\n";
    $responses[] = "Tôi có thể giúp bạn:\n";
    $responses[] = "• Tư vấn về giá thuê\n";
    $responses[] = "• Hướng dẫn cách thuê đồ\n";
    $responses[] = "• Thông tin về quy định\n";
    $responses[] = "• Tìm sản phẩm theo danh mục\n";
    $responses[] = "• Thông tin thanh toán\n\n";
    $responses[] = "Bạn cần hỗ trợ gì? 😊";
}

elseif (preg_match('/\b(cảm ơn|thanks|thank you|cám ơn)\b/u', $msg_lower)) {
    $responses[] = "😊 Không có gì! Nếu bạn cần thêm thông tin, đừng ngại hỏi tôi nhé!\n\n";
    $responses[] = "Chúc bạn có trải nghiệm thuê đồ tuyệt vời tại ZuRii Shop! ✨";
}

else {
    $responses[] = "🤔 Tôi chưa hiểu rõ câu hỏi của bạn.\n\n";
    $responses[] = "Bạn có thể hỏi tôi về:\n";
    $responses[] = "• Giá thuê và quy định\n";
    $responses[] = "• Cách thuê đồ\n";
    $responses[] = "• Thông tin sản phẩm\n";
    $responses[] = "• Thanh toán và số dư\n";
    $responses[] = "• Liên hệ shop\n\n";
    $responses[] = "Hoặc bạn có thể nhắn tin trực tiếp cho nhân viên để được hỗ trợ tốt hơn!";
}

$response_text = implode('', $responses);

echo json_encode([
    'success' => true,
    'response' => $response_text,
    'is_ai' => true
], JSON_UNESCAPED_UNICODE);

