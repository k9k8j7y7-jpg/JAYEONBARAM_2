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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $full_description = $_POST['full_description'];
    $usage_guide = $_POST['usage_guide'];
    $ingredients = $_POST['ingredients'];
    $main_features = $_POST['main_features'];

    // 1. 상세 정보 INSERT or UPDATE
    $stmt = $pdo->prepare("INSERT INTO product_details (product_id, full_description, usage_guide, ingredients, main_features) 
                           VALUES (?, ?, ?, ?, ?) 
                           ON DUPLICATE KEY UPDATE 
                           full_description=VALUES(full_description), 
                           usage_guide=VALUES(usage_guide), 
                           ingredients=VALUES(ingredients), 
                           main_features=VALUES(main_features)");
    
    // ON DUPLICATE KEY UPDATE를 쓰려면 product_id에 UNIQUE 인덱스가 있어야 함. 
    // 임시로 DELETE 후 INSERT 처리
    $pdo->prepare("DELETE FROM product_details WHERE product_id = ?")->execute([$product_id]);
    $stmt = $pdo->prepare("INSERT INTO product_details (product_id, full_description, usage_guide, ingredients, main_features) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$product_id, $full_description, $usage_guide, $ingredients, $main_features])) {
        $message = "상세 정보가 성공적으로 등록되었습니다!";
    }
}

// 상품 목록 가져오기
$products = $pdo->query("SELECT id, name FROM products ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>JAYEONBARAM - 제품 상세 관리</title>
    <style>
        body { font-family: 'Pretendard', sans-serif; background: #f0f4f8; display: flex; justify-content: center; padding: 40px; }
        .container { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); width: 600px; }
        h1 { color: #0A3D2E; font-size: 22px; margin-bottom: 30px; text-align: center; border-bottom: 2px solid #0A3D2E; padding-bottom: 15px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 10px; font-weight: 600; color: #444; font-size: 14px; }
        input, select, textarea { width: 100%; padding: 14px; border: 1px solid #e1e8ed; border-radius: 12px; box-sizing: border-box; font-size: 15px; outline: none; transition: 0.3s; }
        input:focus, select:focus, textarea:focus { border-color: #0A3D2E; box-shadow: 0 0 0 3px rgba(10, 61, 46, 0.1); }
        button { width: 100%; padding: 16px; background: #0A3D2E; color: white; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; transition: 0.3s; font-size: 16px; margin-top: 10px; }
        button:hover { background: #082d22; transform: translateY(-2px); }
        .message { padding: 15px; background: #e8f5e9; color: #2e7d32; border-radius: 12px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .nav-links { margin-top: 25px; text-align: center; font-size: 13px; color: #888; }
        .nav-links a { color: #0A3D2E; text-decoration: none; font-weight: 600; margin: 0 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>제품 상세 정보 관리자</h1>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>대상 상품 선택</label>
                <select name="product_id" required>
                    <option value="">상품을 선택하세요</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?php echo $p['id']; ?>"><?php echo "[" . $p['id'] . "] " . $p['name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>주요 특성 (Main Features)</label>
                <input type="text" name="main_features" required placeholder="예: 고농축 단백질 영양 공급, 모발 큐티클 정돈">
            </div>
            <div class="form-group">
                <label>상세 설명 (Full Description)</label>
                <textarea name="full_description" rows="5" required placeholder="상세페이지에 들어갈 긴 설명을 입력하세요"></textarea>
            </div>
            <div class="form-group">
                <label>사용 방법 (Usage Guide)</label>
                <textarea name="usage_guide" rows="3" required placeholder="예: 샴푸 후 적당량을 덜어..."></textarea>
            </div>
            <div class="form-group">
                <label>전성분 (Ingredients)</label>
                <textarea name="ingredients" rows="3" required placeholder="전성분을 쉼표로 구분하여 입력하세요"></textarea>
            </div>
            <button type="submit">상세 정보 저장하기</button>
        </form>
        <div class="nav-links">
            <a href="admin.php">기본 상품 등록</a> | 
            <a href="http://52.78.157.86/api/get_products.php?category=shop" target="_blank">데이터 확인</a>
        </div>
    </div>
</body>
</html>
