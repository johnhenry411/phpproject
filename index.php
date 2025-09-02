<?php
// Database credentials
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'crud_app');

// Attempt to connect to MySQL database
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn === false) {
    die("ERROR: Could not connect. " . mysqli_connect_error());
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? $_GET['id'] : null;

$message = "";

// Handle CRUD operations
switch ($action) {
    case 'create':
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $name = trim($_POST["name"]);
            $description = trim($_POST["description"]);
            $price = trim($_POST["price"]);

            if (!empty($name) && is_numeric($price) && $price >= 0) {
                $sql = "INSERT INTO products (name, description, price) VALUES (?, ?, ?)";
                if ($stmt = mysqli_prepare($conn, $sql)) {
                    mysqli_stmt_bind_param($stmt, "ssd", $param_name, $param_description, $param_price);
                    $param_name = $name;
                    $param_description = $description;
                    $param_price = $price;
                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Product created successfully!";
                    } else {
                        $message = "Error: Could not create product.";
                    }
                    mysqli_stmt_close($stmt);
                }
            } else {
                $message = "Error: Please provide valid product details.";
            }
        }
        break;

    case 'update':
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $id = $_POST["id"];
            $name = trim($_POST["name"]);
            $description = trim($_POST["description"]);
            $price = trim($_POST["price"]);

            if (!empty($name) && is_numeric($price) && $price >= 0 && !empty($id)) {
                $sql = "UPDATE products SET name=?, description=?, price=? WHERE id=?";
                if ($stmt = mysqli_prepare($conn, $sql)) {
                    mysqli_stmt_bind_param($stmt, "ssdi", $param_name, $param_description, $param_price, $param_id);
                    $param_name = $name;
                    $param_description = $description;
                    $param_price = $price;
                    $param_id = $id;
                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Product updated successfully!";
                    } else {
                        $message = "Error: Could not update product.";
                    }
                    mysqli_stmt_close($stmt);
                }
            } else {
                $message = "Error: Please provide valid product details.";
            }
        }
        break;

    case 'delete':
        if (isset($_GET['id']) && !empty(trim($_GET['id']))) {
            $id = trim($_GET['id']);
            $sql = "DELETE FROM products WHERE id = ?";
            if ($stmt = mysqli_prepare($conn, $sql)) {
                mysqli_stmt_bind_param($stmt, "i", $param_id);
                $param_id = $id;
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Product deleted successfully!";
                } else {
                    $message = "Error: Could not delete product.";
                }
                mysqli_stmt_close($stmt);
            }
        }
        break;

    default:
        // List products
        break;
}

// Display forms or list
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PHP CRUD App</title>
    <style>
        body { font-family: sans-serif; max-width: 960px; margin: auto; padding: 20px; }
        .container { margin: 20px 0; }
        .message { padding: 10px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; margin-bottom: 20px; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; }
        .actions a { margin-right: 10px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Simple PHP CRUD App</h1>

        <?php if (!empty($message)) { ?>
            <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : ''; ?>">
                <?php echo $message; ?>
            </div>
        <?php } ?>

        <?php if ($action == 'create' || ($action == 'update' && !empty($id))) {
            $name = $description = $price = "";
            $form_title = "Create Product";
            $submit_text = "Add Product";
            $hidden_id_input = "";

            if ($action == 'update' && !empty($id)) {
                $sql = "SELECT name, description, price FROM products WHERE id = ?";
                if ($stmt = mysqli_prepare($conn, $sql)) {
                    mysqli_stmt_bind_param($stmt, "i", $param_id);
                    $param_id = $id;
                    if (mysqli_stmt_execute($stmt)) {
                        $result = mysqli_stmt_get_result($stmt);
                        if (mysqli_num_rows($result) == 1) {
                            $row = mysqli_fetch_assoc($result);
                            $name = $row['name'];
                            $description = $row['description'];
                            $price = $row['price'];
                            $form_title = "Update Product";
                            $submit_text = "Save Changes";
                            $hidden_id_input = "<input type='hidden' name='id' value='$id'>";
                        }
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        ?>
            <h2><?php echo $form_title; ?></h2>
            <form action="?action=<?php echo $action; ?>" method="post">
                <?php echo $hidden_id_input; ?>
                <div>
                    <label>Name:</label><br>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                </div>
                <div>
                    <label>Description:</label><br>
                    <textarea name="description"><?php echo htmlspecialchars($description); ?></textarea>
                </div>
                <div>
                    <label>Price:</label><br>
                    <input type="number" name="price" step="0.01" value="<?php echo htmlspecialchars($price); ?>" required>
                </div>
                <div style="margin-top: 15px;">
                    <button type="submit"><?php echo $submit_text; ?></button>
                    <a href="index.php">Cancel</a>
                </div>
            </form>
        <?php } else { ?>
            <div style="overflow: hidden;">
                <h2 style="float: left;">Product List</h2>
                <a href="?action=create" style="float: right;">Add New Product</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM products ORDER BY created_at DESC";
                    $result = mysqli_query($conn, $sql);
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['description']) . "</td>";
                            echo "<td>$" . htmlspecialchars(number_format($row['price'], 2)) . "</td>";
                            echo "<td class='actions'>";
                            echo "<a href='?action=update&id=" . htmlspecialchars($row['id']) . "'>Edit</a>";
                            echo "<a href='?action=delete&id=" . htmlspecialchars($row['id']) . "' onclick=\"return confirm('Are you sure you want to delete this product?');\">Delete</a>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5'>No products found.</td></tr>";
                    }
                    mysqli_close($conn);
                    ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</body>
</html>