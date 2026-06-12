<?php
session_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');
error_reporting(E_ALL);
include '../config/config.php';

// Hàm tìm kiếm sản phẩm
function searchProducts($query, $conn, $category = null) {
    $keywords = explode(' ', strtolower($query));
    $params = [];
    $types = '';

    // ✅ Normalize name: xóa \r\n, khoảng trắng kép
    $sql = "SELECT sanpham.MaSP, sanpham.TieuDe, sanpham.Gia, sanpham.MoTa, 
            TRIM(REPLACE(REPLACE(REPLACE(danhmuc.name, '\r', ''), '\n', ''), '  ', ' ')) AS DanhMuc, 
            GROUP_CONCAT(dmucanh.anhdmuc) AS images 
            FROM sanpham 
            INNER JOIN danhmuc ON sanpham.MaDMuc = danhmuc.id 
            LEFT JOIN dmucanh ON sanpham.MaSP = dmucanh.MaSP";
    
    if ($category) {
        // ✅ Normalize input và dùng LIKE để tránh lỗi encoding
        $normalizedCategory = preg_replace('/\s+/', ' ', trim($category));
        $sql .= " WHERE TRIM(REPLACE(REPLACE(REPLACE(danhmuc.name, '\r', ''), '\n', ''), '  ', ' ')) LIKE ?";
        $params[] = "%".$normalizedCategory."%";
        $types .= 's';
    } elseif (!empty($keywords)) {
        $sql .= " WHERE (";
        foreach ($keywords as $index => $keyword) {
            if ($index > 0) $sql .= " OR ";
            $sql .= "(LOWER(sanpham.TieuDe) LIKE ? OR LOWER(sanpham.MoTa) LIKE ? OR LOWER(danhmuc.name) LIKE ?)";
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
            $types .= 'sss';
        }
        $sql .= ")";
    }

    $sql .= " GROUP BY sanpham.MaSP LIMIT 3";
    error_log("SQL Query: " . $sql . " - Params: " . json_encode($params));

    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Lỗi chuẩn bị truy vấn SQL: ' . $conn->error);
        }
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'MaSP' => $row['MaSP'],
                'TieuDe' => $row['TieuDe'],
                'Gia' => $row['Gia'],
                'DanhMuc' => $row['DanhMuc'],
                'MoTa' => $row['MoTa'] ?: 'Không có mô tả.',
                'images' => $row['images'] ? explode(',', $row['images']) : []
            ];
        }

        $stmt->close();
        error_log("Số lượng sản phẩm tìm được cho query '$query' (danh mục: " . ($category ?: 'không') . "): " . count($products));
        return $products;
    } catch (Exception $e) {
        error_log("Lỗi tìm kiếm sản phẩm: " . $e->getMessage());
        return ['error' => 'Lỗi truy vấn SQL: ' . $e->getMessage()];
    }
}

// Hàm lấy tất cả sản phẩm
function getAllProducts($conn) {
    // ✅ Normalize name trong query
    $sql = "SELECT sanpham.MaSP, sanpham.TieuDe, sanpham.Gia, sanpham.MoTa, 
            TRIM(REPLACE(REPLACE(REPLACE(danhmuc.name, '\r', ''), '\n', ''), '  ', ' ')) AS DanhMuc, 
            GROUP_CONCAT(dmucanh.anhdmuc) AS images 
            FROM sanpham 
            INNER JOIN danhmuc ON sanpham.MaDMuc = danhmuc.id 
            LEFT JOIN dmucanh ON sanpham.MaSP = dmucanh.MaSP 
            GROUP BY sanpham.MaSP 
            ORDER BY sanpham.TieuDe ASC";
    try {
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception('Lỗi truy vấn SQL: ' . $conn->error);
        }
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'MaSP' => $row['MaSP'],
                'TieuDe' => $row['TieuDe'],
                'Gia' => $row['Gia'],
                'DanhMuc' => $row['DanhMuc'],
                'MoTa' => $row['MoTa'] ?: 'Không có mô tả.',
                'images' => $row['images'] ? explode(',', $row['images']) : []
            ];
        }
        error_log("Số lượng sản phẩm lấy được: " . count($products));
        return $products;
    } catch (Exception $e) {
        error_log("Lỗi lấy tất cả sản phẩm: " . $e->getMessage());
        return ['error' => 'Lỗi truy vấn SQL: ' . $e->getMessage()];
    }
}

// Hàm lấy tất cả danh mục
function getCategories($conn) {
    // ✅ Normalize name: xóa \r\n và khoảng trắng kép
    $sql = "SELECT DISTINCT TRIM(REPLACE(REPLACE(REPLACE(name, '\r', ''), '\n', ''), '  ', ' ')) as name 
            FROM danhmuc ORDER BY name ASC";
    try {
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception('Lỗi truy vấn SQL: ' . $conn->error);
        }
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = trim($row['name']);
        }
        error_log("Số lượng danh mục lấy được: " . count($categories) . " - Danh sách: " . implode(", ", $categories));
        return $categories;
    } catch (Exception $e) {
        error_log("Lỗi lấy danh mục: " . $e->getMessage());
        return ['error' => 'Lỗi truy vấn SQL: ' . $e->getMessage()];
    }
}

// Hàm kiểm tra xem câu hỏi có chứa danh mục không
function isCategoryInQuery($query, $categories) {
    $lowerQuery = strtolower($query);
    
    foreach ($categories as $category) {
        $lowerCategory = strtolower(trim($category));
        if (strpos($lowerQuery, $lowerCategory) !== false) {
            error_log("Tìm thấy danh mục chính xác: $category trong câu truy vấn");
            return $category;
        }
        if (strpos($lowerQuery, "banh " . $lowerCategory) !== false) {
            error_log("Tìm thấy danh mục với tiền tố 'banh': $category trong câu truy vấn");
            return $category;
        }
        if (strpos($lowerQuery, "bánh " . $lowerCategory) !== false) {
            error_log("Tìm thấy danh mục với tiền tố 'bánh': $category trong câu truy vấn");
            return $category;
        }
    }
    
    return null;
}

// Tiền xử lý query để nhận diện category tốt hơn
function preprocessQuery($query, $categories) {
    $lowerQuery = strtolower($query);
    
    foreach ($categories as $category) {
        $lowerCategory = strtolower(trim($category));
        if (trim($lowerQuery) == $lowerCategory) {
            error_log("Query chỉ là tên danh mục: $category");
            return $category;
        }
        if (trim($lowerQuery) == "banh " . $lowerCategory || 
            trim($lowerQuery) == "bánh " . $lowerCategory) {
            error_log("Query là 'banh/bánh + danh mục': $category");
            return $category;
        }
    }
    
    return $query;
}

// Xử lý yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);
    if ($input === null) {
        echo json_encode(['error' => 'Invalid JSON input']);
        exit;
    }

    $query = trim($input['message'] ?? '');
    if ($query === '') {
        echo json_encode(['error' => 'No message received']);
        exit;
    }

    // Kiểm tra các câu trả lời xác nhận từ người dùng
    $isYesResponse = preg_match('/^(có|ok|oke|okay|yes|xem|được|đồng ý|đúng|muốn|vâng|uk|ừ)$/ui', $query);
    if ($isYesResponse && isset($_SESSION['last_product'])) {
        $product = $_SESSION['last_product'];
        $context = "Bạn là một chatbot chuyên về bánh ngọt của website Cái Tiệm Bánh Ngọt. Dưới đây là thông tin sản phẩm:\n";
        $context .= "Tên sản phẩm: {$product['TieuDe']} \n" .
                    "Giá: " . number_format($product['Gia'], 0, ',', '.') . " đ \n" .
                    "Danh mục: {$product['DanhMuc']} \n" .
                    "Mô tả: {$product['MoTa']} \n";
        $context .= "----------------------------------------\n";
        $context .= "Dựa trên dữ liệu này, hãy trả lời câu hỏi sau của người dùng: \"$query\"";

        $images = !empty($product['images']) ? ["imgs/{$product['images'][0]}"] : [];
    } else {
        // Kiểm tra loại câu hỏi
        $isCategoryQuery = preg_match('/có những loại sản phẩm nào|có những loại bánh nào|loại bánh|danh mục bánh/i', $query);
        $isDetailQuery = preg_match('/xem chi tiết bánh|chi tiết bánh|thông tin chi tiết bánh/i', $query);
        $isSpecificDetailQuery = preg_match('/chi tiết|thông tin chi tiết|chi tiết về|mo tả chi tiết|thông tin về|thông tin bánh/i', $query);

        $categories = getCategories($conn);
        if (isset($categories['error'])) {
            echo json_encode(['error' => $categories['error']]);
            exit;
        }

        $processedQuery = preprocessQuery($query, $categories);
        $matchedCategory = ($processedQuery !== $query) ? $processedQuery : isCategoryInQuery($query, $categories);

        // ✅ DEBUG: Log matched category
        if ($matchedCategory) {
            error_log("DEBUG: Matched category = '$matchedCategory'");
        }

        $context = "Bạn là một chatbot chuyên về bánh ngọt của website Cái Tiệm Bánh Ngọt.\n";

        // Thêm thông tin người dùng vào context nếu đã đăng nhập
        if (isset($_SESSION['user_name'])) {
            $context .= "Người dùng hiện tại: {$_SESSION['user_name']}\n";
        }

        $context .= "Dưới đây là dữ liệu từ database:\n";
        $showImages = $isSpecificDetailQuery || $isDetailQuery;
        $productData = [];

        if ($isCategoryQuery) {
            if (empty($categories)) {
                $context .= "Hiện tại không có danh mục bánh nào trong hệ thống.\n";
            } else {
                $context .= "Danh sách tất cả các loại bánh (danh mục, tổng cộng: " . count($categories) . " danh mục):\n";
                foreach ($categories as $index => $category) {
                    $context .= ($index + 1) . ". $category\n";
                }
            }
        } elseif ($isDetailQuery && !$isSpecificDetailQuery) {
            $productData = getAllProducts($conn);
            if (isset($productData['error'])) {
                echo json_encode(['error' => $productData['error']]);
                exit;
            }

            if (empty($productData)) {
                $context .= "Hiện tại không có sản phẩm nào trong hệ thống.\n";
            } else {
                $context .= "Danh sách tất cả sản phẩm bánh (tổng cộng: " . count($productData) . " sản phẩm):\n";
                foreach ($productData as $index => $product) {
                    $context .= ($index + 1) . ". Tên sản phẩm: {$product['TieuDe']} \n" .
                        "Giá: " . number_format($product['Gia'], 0, ',', '.') . " đ \n" .
                        "Danh mục: {$product['DanhMuc']} \n" .
                        "Mô tả: {$product['MoTa']} \n";
                    $context .= "----------------------------------------\n";
                }
            }
        } elseif ($matchedCategory) {
            $context .= "Thông tin về danh mục '$matchedCategory':\n";
            $productData = searchProducts($query, $conn, $matchedCategory);
            
            // ✅ DEBUG: Log số sản phẩm
            error_log("DEBUG: Found " . count($productData) . " products for category '$matchedCategory'");
            
            if (isset($productData['error'])) {
                echo json_encode(['error' => $productData['error']]);
                exit;
            }

            if (empty($productData)) {
                $context .= "Hiện tại, tiệm chưa có sản phẩm cụ thể nào thuộc danh mục '$matchedCategory' trong hệ thống. Bạn có thể liên hệ qua số (028) 1234-5678 để được tư vấn thêm về các sản phẩm sắp ra mắt!\n";
            } else {
                $context .= "Danh sách sản phẩm thuộc danh mục '$matchedCategory' (tổng cộng: " . count($productData) . " sản phẩm):\n";
                foreach ($productData as $index => $product) {
                    $context .= ($index + 1) . ". Tên sản phẩm: {$product['TieuDe']} - Giá: " . number_format($product['Gia'], 0, ',', '.') . " đ\n";
                    if (count($productData) === 1) {
                        $_SESSION['last_product'] = $product;
                    }
                }
                $context .= "\nBạn muốn xem chi tiết sản phẩm nào? (Ví dụ: 'chi tiết về {$productData[0]['TieuDe']}')\n";
            }
        } elseif ($isSpecificDetailQuery) {
            $productData = searchProducts($query, $conn);
            if (isset($productData['error'])) {
                echo json_encode(['error' => $productData['error']]);
                exit;
            }

            if (empty($productData)) {
                $context .= "Không tìm thấy sản phẩm nào liên quan đến '$query'.\n";
            } else {
                $context .= "Thông tin chi tiết sản phẩm:\n";
                foreach ($productData as $product) {
                    $context .= "Tên sản phẩm: {$product['TieuDe']} \n" .
                        "Giá: " . number_format($product['Gia'], 0, ',', '.') . " đ \n" .
                        "Danh mục: {$product['DanhMuc']} \n" .
                        "Mô tả: {$product['MoTa']} \n";
                    $context .= "----------------------------------------\n";
                }
            }
        } else {
            $productData = searchProducts($query, $conn);
            if (isset($productData['error'])) {
                echo json_encode(['error' => $productData['error']]);
                exit;
            }

            if (empty($productData)) {
                $context .= "Không tìm thấy sản phẩm nào liên quan đến '$query'. Vui lòng kiểm tra lại hoặc liên hệ qua số (028) 1234-5678 để được hỗ trợ.\n";
                if (in_array('Sweetbox', $categories)) {
                    $context .= "Lưu ý: Sweetbox là một danh mục bánh tại tiệm, nhưng hiện chưa có sản phẩm cụ thể trong danh mục này. Bạn có muốn biết thêm về các danh mục khác?\n";
                }
            } else {
                $context .= "Kết quả tìm kiếm:\n";
                foreach ($productData as $index => $product) {
                    $context .= "Tên sản phẩm: {$product['TieuDe']} \n" .
                                "Giá: " . number_format($product['Gia'], 0, ',', '.') . " đ \n";
                    if (!empty($product['MoTa']) && $product['MoTa'] !== 'Không có mô tả.') {
                        $context .= "Mô tả: {$product['MoTa']} \n";
                    }
                    if (!empty($product['DanhMuc'])) {
                        $context .= "Danh mục: {$product['DanhMuc']} \n";
                    }
                    $context .= "----------------------------------------\n";
                    if (count($productData) === 1) {
                        $_SESSION['last_product'] = $product;
                    }
                }
                if (count($productData) > 1) {
                    $context .= "\nBạn muốn xem chi tiết sản phẩm nào? (Ví dụ: 'chi tiết về {$productData[0]['TieuDe']}')\n";
                }
            }
        }

        $images = [];
        if ($showImages && !empty($productData)) {
            foreach ($productData as $product) {
                if (!empty($product['images'])) {
                    $images[] = "imgs/{$product['images'][0]}";
                }
            }
        }
    }

    $context .= "Dựa trên dữ liệu này, hãy trả lời câu hỏi sau của người dùng: \"$query\"";

    $systemPrompt = <<<PROMPT
Bạn là một trợ lý chăm sóc khách hàng của Cái Tiệm Bánh, một tiệm bánh ngọt nổi tiếng tại TP. Hồ Chí Minh.

// Thêm hướng dẫn xử lý chào hỏi có tên
- Nếu có thông tin về tên người dùng, hãy bắt đầu câu trả lời với: "Chào bạn [tên người dùng]! Cảm ơn bạn đã liên hệ với Cái Tiệm Bánh. 😊"
- Nếu không có thông tin về tên người dùng, sử dụng lời chào mặc định: "Chào bạn! Cảm ơn bạn đã liên hệ với Cái Tiệm Bánh. 😊"

Dưới đây là thông tin về tiệm:

- **Tên tiệm**: Cái Tiệm Bánh 
- **Địa chỉ**: 123 Đường Bánh Ngọt, Quận 1, TP. Hồ Chí Minh  
- **Số điện thoại**: (028) 1234-5678  
- **Email**: thuan02211108@tgu.edu.vn 

- **Giờ mở cửa**: 8:00 - 22:00, tất cả các ngày trong tuần  
- **Dịch vụ**: Giao hàng tận nơi, đặt bánh theo yêu cầu  
- **Phương thức thanh toán**: Tiền mặt, chuyển khoản ngân hàng (Vietcombank - VANG DUY THUAN)
Tiệm có các loại bánh như: Bánh Entremet, Bánh Mousse, Sweetin, Flan Gato, Bánh Kem Bắp, Sweetbox.

Nhiệm vụ của bạn là trả lời các câu hỏi của khách hàng một cách thân thiện, nhiệt tình và chuyên nghiệp dựa trên dữ liệu được cung cấp trong context. 

- Nếu người dùng hỏi về danh sách loại bánh (ví dụ: "Có những loại bánh nào?", "Loại bánh", "Danh mục bánh"), liệt kê TOÀN BỘ danh mục từ danh sách được cung cấp trong context (ví dụ: Bánh Entremet, Bánh Mousse, Sweetin, v.v.), theo thứ tự số thứ tự (1., 2., ...). KHÔNG rút ngắn, KHÔNG bỏ bớt bất kỳ danh mục nào, KHÔNG thêm ví dụ sản phẩm, và KHÔNG liệt kê sản phẩm cụ thể. Chỉ trả về danh mục thuần túy.
- Nếu người dùng hỏi về một danh mục cụ thể (ví dụ: "thông tin về bánh Sweetbox"), liệt kê tên các sản phẩm trong danh mục. Nếu không có sản phẩm, thông báo rằng danh mục tồn tại nhưng chưa có sản phẩm cụ thể.
- Nếu hỏi "xem chi tiết bánh" mà không chỉ định bánh cụ thể, liệt kê TOÀN BỘ sản phẩm với thông tin đầy đủ (tên, giá, danh mục, mô tả, hình ảnh nếu có).
- Nếu hỏi chi tiết sản phẩm cụ thể, liệt kê tối đa 3 sản phẩm khớp với từ khóa với đầy đủ thông tin (tên, giá, danh mục, mô tả, hình ảnh nếu có).
- Nếu chỉ có thông tin cơ bản (tên, giá), vẫn hiển thị thông tin đó và bổ sung thông tin khác nếu có (danh mục, mô tả, hình ảnh).
- Nếu không có dữ liệu sản phẩm hoặc danh mục, xin lỗi và đề xuất liên hệ qua số điện thoại.
- Nếu khách hàng hỏi về đơn hàng, hướng dẫn họ kiểm tra qua số điện thoại hoặc email.
- Nếu không biết câu trả lời, xin lỗi và hứa sẽ kiểm tra lại với đội ngũ.

Hãy bắt đầu với: "Chào bạn! Cảm ơn bạn đã liên hệ với Cái Tiệm Bánh. 😊"
Từ lần thứ 2 trở đi, không trả lời: "Chào bạn! Cảm ơn bạn đã liên hệ với Cái Tiệm Bánh. 😊", chỉ trả lời thông tin người dùng hỏi một cách thân thiện

PROMPT;

    $apiKey = 'AIzaSyBsOf-RHZNz6vNRNL_IF4ug3mCn_db8KZA';
    $payload = [
        'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents' => [
            ['role' => 'user', 'parts' => [['text' => $context]]]
        ]
    ];

    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $apiKey);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    $responseRaw = curl_exec($ch);
    if (curl_errno($ch)) {
        echo json_encode(['error' => 'Lỗi khi gọi API: ' . curl_error($ch)]);
        exit;
    }
    curl_close($ch);

    $data = json_decode($responseRaw, true);
    if (isset($data['error'])) {
        echo json_encode(['error' => 'Lỗi từ API: ' . ($data['error']['message'] ?? 'Không xác định')]);
        exit;
    }

    $response = $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Xin lỗi, mình chưa thể trả lời bạn lúc này.';
    
    error_log("Phản hồi từ Gemini cho câu hỏi '$query': " . $response);

    $conn->close();
    echo json_encode(['reply' => $response, 'images' => $images]);
    exit;
}
?>