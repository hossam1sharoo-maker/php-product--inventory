<?php
session_start();           //   عشان أخزن المنتجات في السيشن


/* --المتغيرات-- */

$categories = ["Electronics", "Fashion", "Home", "Books", "Sports"]; // available categories

//   الكود بخزن منتجات تجريبية داخل السيشن

if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            "id" => 1,
            "name" => "iPhone 14",
            "description" => "Latest Apple iPhone with A15 Bionic chip, 6.1-inch display, and dual-camera system.",
            "price" => 999.99,
            "category" => "Electronics",
            "image_url" => "https://store.storeimages.cdn-apple.com/4668/as-images.apple.com/is/iphone-14-og-202209?wid=1200&hei=630&fmt=jpeg&qlt=95&.v=1660753619953"
        ],
        [
            "id" => 2,
            "name" => "Laptop	",
            "description" => "Latest Apple iPhone with A15 Bionic chip, 6.1-inch display, and dual-camera system.",
            "price" => 799.99,
            "category" => "Electronics",
            "image_url" => "https://store.storeimages.cdn-apple.com/4668/as-images.apple.com/is/mbp14-spacegray-select-202310?wid=1200&hei=630&fmt=jpeg&qlt=95&.v=1699564899157"
        ]
    ];
}

// هنا بربط مصفوفة المنتجات عشان أعدل عليها بسهولة
$products = &$_SESSION['products'];

// متغيرات للمساعدة (أخطاء + بيانات الإدخال + رسالة نجاح)


function sanitize($value) {
    return trim($value);
}

function is_valid_url($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// مصفوفة للأخطاء وبيانات الفورم
$errors = []; 
$submittedData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => '',
    'image_url' => ''
];

$editing = false;        // عشان اعرف إذا أنا بعمل تعديل أو إضافة
$edit_id = null;        // رقم المنتج اللي بدي أعدله


//هان لو المستخدم ضغط زر إضافة أو تعديل أو حذف 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : 'add';


        // لو العملية حذف
    if ($action === 'delete' && isset($_POST['id'])) {

        $del_id = (int)$_POST['id'];
        foreach ($products as $k => $p) {
            if ((int)$p['id'] === $del_id) {
                array_splice($products, $k, 1);
                $_SESSION['success'] = "Product deleted successfully.";
                break;
            }
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // بجيب القيم اللي دخلها المستخدم من الفورم

    $submittedData['name'] = sanitize($_POST['name'] ?? '');
    $submittedData['description'] = sanitize($_POST['description'] ?? '');
    $submittedData['price'] = sanitize($_POST['price'] ?? '');
    $submittedData['category'] = sanitize($_POST['category'] ?? '');
    $submittedData['image_url'] = sanitize($_POST['image_url'] ?? '');


    // تحقق من البيانات (Validation)
    if ($submittedData['name'] === '') {
        $errors['name'] = "Product name is required.";
    } elseif (mb_strlen($submittedData['name']) < 2) {
        $errors['name'] = "Product name must be at least 2 characters.";
    }

    if ($submittedData['description'] === '') {
        $errors['description'] = "Product description is required.";
    } elseif (mb_strlen($submittedData['description']) < 10) {
        $errors['description'] = "Description should be at least 10 characters.";
    }

    if ($submittedData['price'] === '') {
        $errors['price'] = "Product price is required.";
    } elseif (!is_numeric($submittedData['price']) || (float)$submittedData['price'] <= 0) {
        $errors['price'] = "Price must be a positive number.";
    }

    if ($submittedData['category'] === '') {
        $errors['category'] = "Product category is required.";
    } elseif (!in_array($submittedData['category'], $categories)) {
        $errors['category'] = "Selected category is invalid.";
    }

    if ($submittedData['image_url'] !== '' && !is_valid_url($submittedData['image_url'])) {
        $errors['image_url'] = "Image URL is invalid (must be a full URL starting with http/https).";
    }


    // لو  بدي اخلي المستخدم بيعدل على منتج
    if ($action === 'update' && isset($_POST['id'])) {
        $editing = true;
        $edit_id = (int)$_POST['id'];


        $exists = false;
        foreach ($products as $p) {
            if ((int)$p['id'] === $edit_id) { $exists = true; break; }
        }
        if (!$exists) {
            $errors['general'] = "Product to update was not found.";
        }
    }


    // لو مافي أخطاء
    if (empty($errors)) {
        if ($action === 'update' && $editing) {

            // تعديل المنتج
            foreach ($products as $k => $p) {
                if ((int)$p['id'] === $edit_id) {
                    $products[$k]['name'] = htmlspecialchars($submittedData['name']);
                    $products[$k]['description'] = htmlspecialchars($submittedData['description']);
                    $products[$k]['price'] = (float)$submittedData['price'];
                    $products[$k]['category'] = htmlspecialchars($submittedData['category']);
                    $products[$k]['image_url'] = htmlspecialchars($submittedData['image_url']);
                    $_SESSION['success'] = "Product updated successfully.";
                    break;
                }
            }

            $submittedData = ['name'=>'','description'=>'','price'=>'','category'=>'','image_url'=>''];


            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
           

            // مشان لو بدي اضيف منتج جديد

            $maxId = 0;
            foreach ($products as $p) {
                if ((int)$p['id'] > $maxId) $maxId = (int)$p['id'];
            }
            $newId = $maxId + 1;

            $products[] = [
                'id' => $newId,
                'name' => htmlspecialchars($submittedData['name']),
                'description' => htmlspecialchars($submittedData['description']),
                'price' => (float)$submittedData['price'],
                'category' => htmlspecialchars($submittedData['category']),
                'image_url' => htmlspecialchars($submittedData['image_url'])
            ];

            $_SESSION['success'] = "Product added successfully.";


            $submittedData = ['name'=>'','description'=>'','price'=>'','category'=>'','image_url'=>''];

      
            // بعد ما اعمل اضافة او تعديل بعمل ريفرش
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    } else {
       
        
    }
}

// لو المستخدم ضغط Edit من الجدول

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit_id'])) {
    $eid = (int)$_GET['edit_id'];
    foreach ($products as $p) {
        if ((int)$p['id'] === $eid) {
            $submittedData['name'] = htmlspecialchars_decode($p['name']);
            $submittedData['description'] = htmlspecialchars_decode($p['description']);
            $submittedData['price'] = $p['price'];
            $submittedData['category'] = $p['category'];
            $submittedData['image_url'] = $p['image_url'] ?? '';
            $editing = true;
            $edit_id = $eid;
            break;
        }
    }
}



$flashSuccess = '';
if (isset($_SESSION['success'])) {
    $flashSuccess = $_SESSION['success'];
    unset($_SESSION['success']);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PHP Product Inventory - Assignment 2</title>


    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container my-5">
    <h1 class="mb-4 text-center">Product Inventory (Assignment - 2)</h1>



    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flashSuccess) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>


    <?php if (!empty($errors) && isset($errors['general'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
    <?php elseif (!empty($errors)): ?>
        <div class="alert alert-danger">There are errors in the form. Please check the highlighted fields.</div>
    <?php endif; ?>

    <div class="row">


    <div class="col-lg-5 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <?= $editing ? "Edit Product" : "Add New Product" ?>
                </div>
                <div class="card-body">
                    <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">


                    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
                        <?php if ($editing && $edit_id !== null): ?>
                            <input type="hidden" name="id" value="<?= (int)$edit_id ?>">
                        <?php endif; ?>

                        <!-- Name -->
                        <div class="mb-3">
                            <label for="name" class="form-label">Product Name</label>
                            <input id="name" name="name" type="text"
                                   class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                   value="<?= htmlspecialchars($submittedData['name']) ?>">
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="3"
                                      class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= htmlspecialchars($submittedData['description']) ?></textarea>
                            <?php if (isset($errors['description'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['description']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Price -->
                        <div class="mb-3">
                            <label for="price" class="form-label">Price (USD)</label>
                            <input id="price" name="price" type="text"
                                   class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                   value="<?= htmlspecialchars($submittedData['price']) ?>">
                            <?php if (isset($errors['price'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['price']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Category -->
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <select id="category" name="category"
                                    class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>">
                                <option value="">-- Select category --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>"
                                        <?= $submittedData['category'] === $c ? 'selected' : '' ?> >
                                        <?= htmlspecialchars($c) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['category']) ?></div>
                            <?php endif; ?>
                        </div>



                        <div class="mb-3">
                            <label for="image_url" class="form-label">Image URL (optional)</label>
                            <input id="image_url" name="image_url" type="text"
                                   class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>"
                                   value="<?= htmlspecialchars($submittedData['image_url']) ?>">
                            <?php if (isset($errors['image_url'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['image_url']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-grid">
                          <button type="submit" class="btn <?= $editing ? 'btn-warning' : 'btn-dark' ?>">
                                <?= $editing ? 'Update Product' : 'Add Product' ?>
                            </button>
                        </div>

                        <?php if ($editing): ?>
                            <div class="mt-2">
                                <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="btn btn-link">Cancel edit</a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>



        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">Product List</div>
                <div class="card-body">
                    <?php if (empty($products)): ?>
                        <p class="text-muted">No products yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th style="width:60px;">#</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th style="width:110px;">Price (USD)</th>
                                        <th style="width:120px;">Category</th>
                                        <th style="width:90px;">Image</th>
                                        <th style="width:150px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($products as $prod): ?>
                                    <tr>
                                        <td><?= (int)$prod['id'] ?></td>
                                        <td><?= htmlspecialchars($prod['name']) ?></td>
                                        <td><?= htmlspecialchars($prod['description']) ?></td>
                                        <td><?= number_format((float)$prod['price'], 2) ?></td>
                                        <td><?= htmlspecialchars($prod['category']) ?></td>
                                        <td class="text-center">
                                            <?php if (!empty($prod['image_url'])): ?>
                                                <img src="<?= htmlspecialchars($prod['image_url']) ?>" alt="img" style="max-width:60px; max-height:60px;">
                                            <?php else: ?>
                                                <span class="text-muted small">No image</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">


                                            <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) . '?edit_id=' . (int)$prod['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>



                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= (int)$prod['id'] ?>">
                                                    Delete
                                                </button>



                                                <div class="modal fade" id="deleteModal<?= (int)$prod['id'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= (int)$prod['id'] ?>" aria-hidden="true">
                                                  <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                      <div class="modal-header">
                                                        <h5 class="modal-title" id="deleteModalLabel<?= (int)$prod['id'] ?>">Confirm delete</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                      </div>
                                                      <div class="modal-body">
                                                        Are you sure you want to delete product "<strong><?= htmlspecialchars($prod['name']) ?></strong>"?
                                                      </div>
                                                      <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="m-0 p-0">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?= (int)$prod['id'] ?>">
                                                            <button type="submit" class="btn btn-danger">Delete</button>
                                                        </form>
                                                      </div>
                                                    </div>
                                                  </div>
                                                </div>

                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

            <div class="mt-3 text-muted small">
                <p class="mb-0">Notes:</p>
                <ul>
                    <li>This app stores products in PHP session (so they persist while your browser session exists).</li>
                    <li>To persist across restarts, you can later connect to a file or DB (not required for this assignment).</li>
                </ul>
            </div>
        </div>
    </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>