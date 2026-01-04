<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once 'db.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi kết nối database.']);
    exit;
}
$conn->set_charset('utf8mb4');

try {
    // Lấy tất cả đánh giá
    $reviews_sql = "SELECT r.*, u.fullname, o.product_id, p.name as product_name
                    FROM reviews r
                    INNER JOIN orders o ON r.order_id = o.id
                    LEFT JOIN users u ON r.user_id = u.id
                    LEFT JOIN products p ON o.product_id = p.id
                    ORDER BY r.created_at DESC
                    LIMIT 500";
    $reviews_result = $conn->query($reviews_sql);
    
    $reviews = [];
    $total_rating = 0;
    $rating_count = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $all_texts = [];
    $product_reviews = [];
    
    if ($reviews_result) {
        while ($row = $reviews_result->fetch_assoc()) {
            $rating = (int)($row['rating'] ?? 0);
            if ($rating > 0 && $rating <= 5) {
                $reviews[] = $row;
                $total_rating += $rating;
                $rating_count[$rating]++;
                if (!empty($row['content'])) {
                    $all_texts[] = $row['content'];
                }
                
                $product_id = (int)($row['product_id'] ?? 0);
                if ($product_id > 0) {
                    if (!isset($product_reviews[$product_id])) {
                        $product_reviews[$product_id] = [
                            'product_name' => $row['product_name'] ?? 'Sản phẩm #' . $product_id,
                            'count' => 0,
                            'total_rating' => 0
                        ];
                    }
                    $product_reviews[$product_id]['count']++;
                    $product_reviews[$product_id]['total_rating'] += $rating;
                }
            }
        }
    }
    
    if (empty($reviews)) {
        echo json_encode([
            'success' => false,
            'message' => 'Chưa có đánh giá nào'
        ]);
        exit;
    }
    
    // Tính toán thống kê tổng hợp
    $avg_rating = $total_rating / count($reviews);
    $total_reviews = count($reviews);
    
    // Phân tích từ khóa tích cực/tiêu cực
    $positive_keywords = ['tốt', 'đẹp', 'hài lòng', 'chất lượng', 'ưng ý', 'tuyệt', 'xinh', 'phù hợp', 'ok', 'ổn', 'thích', 'recommend', 'nên mua'];
    $negative_keywords = ['không tốt', 'kém', 'không ưng', 'thất vọng', 'lỗi', 'hỏng', 'không đẹp', 'không phù hợp', 'không nên', 'tệ'];
    
    $positive_count = 0;
    $negative_count = 0;
    $common_themes = [];
    
    foreach ($all_texts as $text) {
        $text_lower = mb_strtolower($text, 'UTF-8');
        foreach ($positive_keywords as $keyword) {
            if (mb_strpos($text_lower, $keyword) !== false) {
                $positive_count++;
                break;
            }
        }
        foreach ($negative_keywords as $keyword) {
            if (mb_strpos($text_lower, $keyword) !== false) {
                $negative_count++;
                break;
            }
        }
    }
    
    $theme_keywords = [
        'chất lượng' => ['chất lượng', 'chất liệu', 'vải', 'may', 'đường chỉ'],
        'size' => ['size', 'vừa', 'rộng', 'chật', 'nhỏ', 'to', 'kích thước'],
        'giá' => ['giá', 'rẻ', 'đắt', 'phù hợp', 'hợp lý', 'đáng giá'],
        'giao hàng' => ['giao hàng', 'ship', 'nhận hàng', 'nhanh', 'chậm', 'đúng hạn'],
        'dịch vụ' => ['dịch vụ', 'nhân viên', 'tư vấn', 'hỗ trợ', 'phục vụ'],
        'hình ảnh' => ['hình ảnh', 'ảnh', 'giống', 'khác', 'màu sắc', 'màu']
    ];
    
    foreach ($theme_keywords as $theme => $keywords) {
        $count = 0;
        foreach ($all_texts as $text) {
            $text_lower = mb_strtolower($text, 'UTF-8');
            foreach ($keywords as $keyword) {
                if (mb_strpos($text_lower, $keyword) !== false) {
                    $count++;
                    break;
                }
            }
        }
        if ($count > 0) {
            $common_themes[$theme] = $count;
        }
    }
    
    arsort($common_themes);
    
    // Tính điểm trung bình theo sản phẩm
    $top_products = [];
    foreach ($product_reviews as $product_id => $data) {
        if ($data['count'] > 0) {
            $avg = $data['total_rating'] / $data['count'];
            $top_products[] = [
                'product_id' => $product_id,
                'product_name' => $data['product_name'],
                'review_count' => $data['count'],
                'average_rating' => round($avg, 1)
            ];
        }
    }
    
    usort($top_products, function($a, $b) {
        return $b['average_rating'] <=> $a['average_rating'];
    });
    $top_products = array_slice($top_products, 0, 5);
    
    $summary = "📊 **Tổng hợp Feedback:**\n\n";
    $summary .= "• **Tổng số đánh giá:** {$total_reviews}\n";
    $summary .= "• **Đánh giá trung bình:** " . number_format($avg_rating, 1) . "/5 ⭐\n\n";
    
    $summary .= "**Phân bố đánh giá:**\n";
    for ($i = 5; $i >= 1; $i--) {
        $percentage = $total_reviews > 0 ? round(($rating_count[$i] / $total_reviews) * 100) : 0;
        $stars = str_repeat('★', $i) . str_repeat('☆', 5 - $i);
        $summary .= "{$stars}: {$rating_count[$i]} ({$percentage}%)\n";
    }
    
    $summary .= "\n**Tổng quan:**\n";
    if ($positive_count > $negative_count) {
        $summary .= "• Phản hồi tích cực chiếm ưu thế ({$positive_count} đánh giá tích cực)\n";
    } elseif ($negative_count > $positive_count) {
        $summary .= "• Có một số phản hồi cần cải thiện ({$negative_count} đánh giá tiêu cực)\n";
    } else {
        $summary .= "• Phản hồi đa dạng từ khách hàng\n";
    }
    
    if (!empty($common_themes)) {
        $summary .= "\n**Chủ đề được đề cập nhiều:**\n";
        $top_themes = array_slice($common_themes, 0, 5, true);
        foreach ($top_themes as $theme => $count) {
            $summary .= "• " . ucfirst($theme) . ": {$count} lần\n";
        }
    }
    
    if (!empty($top_products)) {
        $summary .= "\n**Top sản phẩm được đánh giá cao:**\n";
        foreach ($top_products as $idx => $prod) {
            $summary .= ($idx + 1) . ". {$prod['product_name']}: " . $prod['average_rating'] . "⭐ ({$prod['review_count']} đánh giá)\n";
        }
    }
    
    echo json_encode([
        'success' => true,
        'summary' => [
            'total_reviews' => $total_reviews,
            'average_rating' => round($avg_rating, 1),
            'rating_distribution' => $rating_count,
            'positive_count' => $positive_count,
            'negative_count' => $negative_count,
            'common_themes' => $common_themes,
            'top_products' => $top_products,
            'summary_text' => $summary
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (mysqli_sql_exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}

