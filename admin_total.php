<?php
$host = 'localhost';
$db   = 'jayeonbaram';
$user = 'root';
$pass = 'Xi!R:yFGC4N6';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("DB Connection Failed");
}

$message = "";
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'basic';

// 파일 업로드 헬퍼 함수
function handleUpload($fileKey) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $uploadDir = '/opt/bitnami/apache2/htdocs/images/products/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = time() . '_' . basename($_FILES[$fileKey]['name']);
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $targetPath)) {
        return '/images/products/' . $fileName;
    }
    return null;
}

// 처리 로직
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_basic') {
        $category_id = $_POST['category_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        
        $image_url = handleUpload('image_file');
        if (!$image_url) $image_url = '/images/products/treatment.png';

        $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, image_url) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$category_id, $name, $description, $price, $image_url])) {
            $message = "신규 상품이 등록되었습니다!";
        }
    } else if (isset($_POST['action']) && $_POST['action'] === 'edit_basic') {
        $id = $_POST['id'];
        $category_id = $_POST['category_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        
        $image_url = handleUpload('image_file');
        
        if ($image_url) {
            $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, image_url=? WHERE id=?");
            $stmt->execute([$category_id, $name, $description, $price, $image_url, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=? WHERE id=?");
            $stmt->execute([$category_id, $name, $description, $price, $id]);
        }
        $message = "상품 정보가 수정되었습니다!";
    } else if (isset($_POST['action']) && $_POST['action'] === 'delete_product') {
        $id = $_POST['id'];
        // 상세 정보와 이미지가 있다면 그것도 처리해야 할 수 있지만, 일단 상품만 삭제 (FK 관계에 따라 다름)
        $pdo->prepare("DELETE FROM product_details WHERE product_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
        $message = "상품이 삭제되었습니다!";
    } else if (isset($_POST['action']) && $_POST['action'] === 'save_detail') {
        $product_id = $_POST['product_id'];
        $full_description = $_POST['full_description'];
        $usage_guide = $_POST['usage_guide'];
        $ingredients = $_POST['ingredients'];
        $main_features = $_POST['main_features'];
        
        $detail_image = handleUpload('detail_image_file');
        $usage_image = handleUpload('usage_image_file');

        $stmt_check = $pdo->prepare("SELECT detail_image, usage_image FROM product_details WHERE product_id = ?");
        $stmt_check->execute([$product_id]);
        $existing = $stmt_check->fetch();

        if (!$detail_image && $existing) $detail_image = $existing['detail_image'];
        if (!$usage_image && $existing) $usage_image = $existing['usage_image'];

        $pdo->prepare("DELETE FROM product_details WHERE product_id = ?")->execute([$product_id]);
        $stmt = $pdo->prepare("INSERT INTO product_details (product_id, full_description, usage_guide, ingredients, main_features, detail_image, usage_image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$product_id, $full_description, $usage_guide, $ingredients, $main_features, $detail_image, $usage_image])) {
            $message = "제품 상세 정보가 업데이트되었습니다!";
        }
    }
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
// 수정 시 데이터 불러오기
$edit_product = null;
if ($mode === 'basic' && isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_product = $stmt->fetch();
}

$products_full = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
$products_simple = $pdo->query("SELECT id, name FROM products ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JAYEONBARAM - 통합 관리자</title>
    <style>
        @import url('https://cdn.jsdelivr.net/gh/orioncactus/pretendard/dist/web/static/pretendard.css');
        body { font-family: 'Pretendard', sans-serif; background: #f8fafc; color: #1e293b; margin: 0; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #0A3D2E; color: white; padding: 40px 20px; box-shadow: 4px 0 10px rgba(0,0,0,0.05); }
        .sidebar h2 { font-size: 1.5rem; font-weight: 800; margin-bottom: 40px; text-align: center; }
        .nav-link { display: block; padding: 15px 20px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 12px; margin-bottom: 10px; transition: 0.3s; font-weight: 600; }
        .nav-link:hover { background: rgba(255,255,255,0.1); color: white; }
        .nav-link.active { background: white; color: #0A3D2E; }
        .main-content { flex: 1; padding: 60px; max-width: 1200px; }
        .card { background: white; padding: 40px; border-radius: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; margin-bottom: 40px; }
        h1 { font-size: 1.8rem; font-weight: 700; margin-bottom: 30px; color: #0A3D2E; }
        .form-grid { display: grid; grid-template-cols: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 25px; }
        .form-group.full { grid-column: span 2; }
        label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; color: #475569; }
        input, select, textarea { width: 100%; padding: 12px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem; outline: none; transition: 0.3s; background: #fff; }
        input:focus, select:focus, textarea:focus { border-color: #0A3D2E; }
        button { padding: 14px 24px; background: #0A3D2E; color: white; border: none; border-radius: 12px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        button:hover { opacity: 0.9; transform: translateY(-1px); }
        button.delete { background: #ef4444; padding: 8px 16px; font-size: 0.85rem; }
        button.edit { background: #3b82f6; padding: 8px 16px; font-size: 0.85rem; margin-right: 5px; }
        button.cancel { background: #94a3b8; margin-top: 10px; width: 100%; }
        .message { padding: 15px; background: #f0fdf4; color: #166534; border-radius: 12px; margin-bottom: 30px; text-align: center; border: 1px solid #bbf7d0; }
        
        /* Table Style */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8fafc; text-align: left; padding: 15px; border-bottom: 2px solid #e2e8f0; color: #64748b; font-size: 0.85rem; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.95rem; }
        .prod-img { width: 50px; height: 50px; border-radius: 8px; object-cover: cover; background: #eee; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>자연바람</h2>
        <a href="?mode=basic" class="nav-link <?php echo $mode === 'basic' ? 'active' : ''; ?>">기본 상품 등록/관리</a>
        <a href="?mode=detail" class="nav-link <?php echo $mode === 'detail' ? 'active' : ''; ?>">제품 상세 관리</a>
    </div>

    <div class="main-content">
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($mode === 'basic'): ?>
            <div class="card">
                <h1><?php echo $edit_product ? '상품 수정' : '신규 상품 등록'; ?></h1>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?php echo $edit_product ? 'edit_basic' : 'add_basic'; ?>">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>카테고리</label>
                            <select name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_product && $edit_product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo $cat['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>상품명</label>
                            <input type="text" name="name" required value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" placeholder="상품명">
                        </div>
                        <div class="form-group">
                            <label>가격 (₩)</label>
                            <input type="number" name="price" required value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" placeholder="가격">
                        </div>
                        <div class="form-group">
                            <label>상품 이미지 <?php echo $edit_product ? '(변경 시에만 선택)' : '(필수)'; ?></label>
                            <input type="file" name="image_file" accept="image/*" <?php echo $edit_product ? '' : 'required'; ?>>
                        </div>
                        <div class="form-group full">
                            <label>간략 설명</label>
                            <textarea name="description" rows="2" required><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                        </div>
                    </div>
                    <button type="submit"><?php echo $edit_product ? '수정 내용 저장' : '등록하기'; ?></button>
                    <?php if ($edit_product): ?>
                        <button type="button" class="cancel" onclick="location.href='?mode=basic'">수정 취소</button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card">
                <h1>등록된 상품 리스트</h1>
                <table>
                    <thead>
                        <tr>
                            <th>이미지</th>
                            <th>카테고리</th>
                            <th>상품명</th>
                            <th>가격</th>
                            <th>관리</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products_full as $p): ?>
                            <tr>
                                <td><img src="<?php echo $p['image_url']; ?>" class="prod-img"></td>
                                <td><?php echo $p['category_name']; ?></td>
                                <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                                <td>₩ <?php echo number_format($p['price']); ?></td>
                                <td>
                                    <button class="edit" onclick="location.href='?mode=basic&edit_id=<?php echo $p['id']; ?>'">수정</button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('정말 삭제하시겠습니까?');">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                        <button type="submit" class="delete">삭제</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <div class="card">
                <h1>상세 페이지 관리</h1>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_detail">
                    <div class="form-group">
                        <label>대상 상품 선택</label>
                        <select name="product_id" required>
                            <option value="">상품을 선택하세요</option>
                            <?php foreach ($products_simple as $p): ?>
                                <option value="<?php echo $p['id']; ?>"><?php echo "[" . $p['id'] . "] " . $p['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>상세 설명 이미지 업로드</label>
                            <input type="file" name="detail_image_file" accept="image/*">
                        </div>
                        <div class="form-group">
                            <label>사용 방법 이미지 업로드</label>
                            <input type="file" name="usage_image_file" accept="image/*">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>주요 특성</label>
                        <input type="text" name="main_features" required placeholder="주요 특징 입력">
                    </div>
                    <div class="form-group">
                        <label>상세 설명</label>
                        <textarea name="full_description" rows="4" required placeholder="상세 설명"></textarea>
                    </div>
                    <div class="form-group">
                        <label>사용 방법</label>
                        <textarea name="usage_guide" rows="3" required placeholder="사용 방법"></textarea>
                    </div>
                    <div class="form-group">
                        <label>전성분</label>
                        <textarea name="ingredients" rows="3" required placeholder="전성분"></textarea>
                    </div>
                    <button type="submit">상세 정보 저장하기</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
