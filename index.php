<?php
session_start();
$c = mysqli_connect("localhost", "root", "", "news_system");

// 1. تسجيل الخروج
if(isset($_GET['logout'])){
    session_destroy();
    header("location:index.php");
    exit();
}

// 2. إنشاء حساب
if(isset($_POST['r'])){
    $n = $_POST['n']; $e = $_POST['e']; $p = $_POST['p'];
    mysqli_query($c, "insert into users (name,email,password) values ('$n','$e','$p')");
    echo "<script>alert('تم التسجيل بنجاح');</script>";
}

// 3. تسجيل الدخول
if(isset($_POST['l'])){
    $e = $_POST['e']; $p = $_POST['p'];
    $res = mysqli_query($c, "select * from users where email='$e' and password='$p'");
    if(mysqli_num_rows($res)>0){
        $u = mysqli_fetch_assoc($res);
        $_SESSION['id'] = $u['id'];
        $_SESSION['name'] = $u['name'];
        header("location:index.php");
        exit();
    }else{ echo "<script>alert('البيانات غلط');</script>"; }
}

// 4. إضافة فئة
if(isset($_POST['add_c'])){
    $name = $_POST['c_name'];
    mysqli_query($c, "insert into categories (name) values ('$name')");
}

// 5. إضافة خبر
if(isset($_POST['add_n'])){
    $t = $_POST['t']; $d = $_POST['d']; $cat = $_POST['cat'];
    $img = $_FILES['img']['name'];
    move_uploaded_file($_FILES['img']['tmp_name'], $img);
    $uid = $_SESSION['id'];
    mysqli_query($c, "insert into news (title,details,image,category_id,user_id) values ('$t','$d','$img','$cat','$uid')");
}

// 6. حذف الخبر (تغيير حالته إلى محذوف)
if(isset($_GET['del'])){
    $id = $_GET['del'];
    mysqli_query($c, "update news set is_deleted=1 where id=$id");
    header("location:index.php");
    exit();
}

// 7. تعديل الخبر
if(isset($_POST['up'])){
    $id = $_POST['edit_id']; $t = $_POST['t']; $d = $_POST['d'];
    mysqli_query($c, "update news set title='$t', details='$d' where id=$id");
    header("location:index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <title>نظام الأخبار</title>
</head>
<body>

<?php if(!isset($_SESSION['id'])): ?>
    <h2>إنشاء حساب جديد</h2>
    <form method="post">
        <input type="text" name="n" placeholder="الاسم" required><br><br>
        <input type="email" name="e" placeholder="الايميل" required><br><br>
        <input type="text" name="p" placeholder="الباسورد" required><br><br>
        <input type="submit" name="r" value="تسجيل حساب">
    </form>
    <hr>
    <h2>تسجيل الدخول</h2>
    <form method="post">
        <input type="email" name="e" placeholder="الايميل" required><br><br>
        <input type="text" name="p" placeholder="الباسورد" required><br><br>
        <input type="submit" name="l" value="دخول">
    </form>

<?php else: ?>
    <h1>أهلاً بك يا <?php echo $_SESSION['name']; ?> [ <a href="index.php?logout=1">تسجيل خروج</a> ]</h1>
    <hr>

    <h2>إضافة فئة جديدة</h2>
    <form method="post">
        <input type="text" name="c_name" placeholder="اسم الفئة" required>
        <input type="submit" name="add_c" value="اضافة فئة">
    </form>

    <h3>عرض الفئات</h3>
    <table border="1" cellpadding="5">
        <?php
        $q = mysqli_query($c, "select * from categories");
        while($r = mysqli_fetch_assoc($q)){ echo "<tr><td>".$r['id']."</td><td>".$r['name']."</td></tr>"; }
        ?>
    </table>
    <hr>

    <?php if(isset($_GET['edit'])): 
        $edit_id = $_GET['edit'];
        $res = mysqli_query($c, "select * from news where id=$edit_id");
        $row = mysqli_fetch_assoc($res);
    ?>
        <h2>تعديل الخبر</h2>
        <form method="post">
            <input type="hidden" name="edit_id" value="<?php echo $row['id']; ?>">
            <input type="text" name="t" value="<?php echo $row['title']; ?>"><br><br>
            <textarea name="d"><?php echo $row['details']; ?></textarea><br><br>
            <input type="submit" name="up" value="تحديث البيانات">
        </form>
        <hr>
    <?php endif; ?>

    <h2>إضافة خبر جديد</h2>
    <form method="post" enctype="multipart/form-data">
        <input type="text" name="t" placeholder="العنوان" required><br><br>
        <textarea name="d" placeholder="التفاصيل" required></textarea><br><br>
        <select name="cat">
            <?php
            $q = mysqli_query($c, "select * from categories");
            while($r = mysqli_fetch_assoc($q)){ echo "<option value='".$r['id']."'>".$r['name']."</option>"; }
            ?>
        </select><br><br>
        <input type="file" name="img" required><br><br>
        <input type="submit" name="add_n" value="حفظ الخبر">
    </form>
    <hr>

    <h3>الأخبار النشطة في النظام</h3>
    <table border="1" cellpadding="5">
        <tr><th>العنوان</th><th>التفاصيل</th><th>الصورة</th><th>التحكم</th></tr>
        <?php
        $q = mysqli_query($c, "select * from news where is_deleted=0");
        while($r = mysqli_fetch_assoc($q)){
            echo "<tr>";
            echo "<td>".$r['title']."</td>";
            echo "<td>".$r['details']."</td>";
            echo "<td><img src='".$r['image']."' width='50'></td>";
            echo "<td><a href='index.php?edit=".$r['id']."'>تعديل</a> | <a href='index.php?del=".$r['id']."'>حذف</a></td>";
            echo "</tr>";
        }
        ?>
    </table>

    <h3>الأخبار المحذوفة (deleted)</h3>
    <table border="1" cellpadding="5">
        <tr><th>العنوان</th><th>التفاصيل</th></tr>
        <?php
        $q = mysqli_query($c, "select * from news where is_deleted=1");
        while($r = mysqli_fetch_assoc($q)){
            echo "<tr><td>".$r['title']."</td><td>".$r['details']."</td></tr>";
        }
        ?>
    </table>

<?php endif; ?>

</body>
</html>