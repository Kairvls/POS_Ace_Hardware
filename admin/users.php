//index.php products save function
if(isset($_POST['save'])){
    $original_name = trim($_POST['product_name']); 
    $normalized_name = strtolower($original_name);
    $normalized_name = rtrim($normalized_name, "s");
    $normalized_name = mysqli_real_escape_string($conn, $normalized_name);

    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $minimum = $_POST['minimum_level'];
    $size = $_POST['size'];
    $unit = $_POST['unit'];

    $check = mysqli_query($conn, "
        SELECT id FROM products 
        WHERE LOWER(TRIM(TRAILING 's' FROM product_name)) = '$normalized_name'
    ");

    if(mysqli_num_rows($check) > 0){
        $error = "duplicate_add";
    } else {
        $imagePath = null;

        if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
            $targetDir = "uploads/";
            if(!is_dir($targetDir)) mkdir($targetDir, 0777, true);

            $imagePath = $targetDir . time() . "_" . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);
        }

        // Auto-generate barcode
        $barcode_query = mysqli_query($conn, "
            SELECT barcode 
            FROM products 
            WHERE barcode IS NOT NULL 
            ORDER BY id DESC 
            LIMIT 1
        ");

        if(mysqli_num_rows($barcode_query) > 0){
            $last_barcode = mysqli_fetch_assoc($barcode_query)['barcode'];

            // Extract number part from P1001
            $last_number = intval(substr($last_barcode, 1));

            $new_number = $last_number + 1;
            $barcode = "P" . $new_number;
        } else {
            // First product barcode
            $barcode = "P1001";
        }

        mysqli_query($conn, "
            INSERT INTO products 
            (product_name, category, price, quantity, minimum_level, image, barcode, size, unit) 
            VALUES 
            ('$original_name', '$category', '$price', '$quantity', '$minimum', '$imagePath', '$barcode', '$size', '$unit')
        ");

        $success = "added";
    }
}